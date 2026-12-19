<?php

namespace Modules\Health\Http\Controllers;

use App\Models\District;
use App\Models\Person;
use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Health\Entities\HealPatient;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Modules\Dental\Entities\DentAppointment;
use Modules\Health\Rules\PeruMobile;
use Modules\Health\Support\HealthPhoneNumber;

class HealPatientController extends Controller
{
    use ValidatesRequests;
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        $patients = (new HealPatient())->newQuery();
        $patients = $patients->join('people', 'heal_patients.person_id', 'people.id')
            ->select(
                'heal_patients.id',
                'heal_patients.person_id',
                'heal_patients.patient_code',
                'people.document_type_id',
                'people.full_name',
                'people.number',
                'people.telephone',
                'people.email',
                'people.address',
                'people.birthdate',
                'heal_patients.created_at',
                'people.image',
                'people.gender'
            );
        // Busca por nombre, número de documento o teléfono.
        if (filled(request()->input('search'))) {
            $termino = '%' . trim(request()->input('search')) . '%';
            $patients->where(function ($query) use ($termino) {
                $query->where('people.full_name', 'like', $termino)
                    ->orWhere('people.number', 'like', $termino)
                    ->orWhere('people.telephone', 'like', $termino);
            });
        }

        if (request()->query('sort')) {
            $attribute = request()->query('sort');
            $sort_order = 'ASC';
            if (strncmp($attribute, '-', 1) === 0) {
                $sort_order = 'DESC';
                $attribute = substr($attribute, 1);
            }
            $patients->orderBy($attribute, $sort_order);
        } else {
            // Calificado: con el join, latest() sería ambiguo entre tablas.
            $patients->latest('heal_patients.created_at');
        }

        // Tamaño de página elegido por el usuario (solo valores permitidos, para no cargar la tabla completa).
        $perPage = in_array((int) request('per_page'), [10, 20, 50, 100], true) ? (int) request('per_page') : 10;

        $patients = $patients->paginate($perPage)->onEachSide(2)->withQueryString();

        return Inertia::render('Health::Patients/CardList', [
            'patients' => $patients,
            'filters' => request()->all(['search', 'per_page']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $identityDocumentTypes = DB::table('identity_document_type')->get();

        $ubigeo = District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                'districts.name AS district_name',
                'provinces.name AS province_name',
                'departments.name AS department_name'
            )
            ->get();

        return Inertia::render('Health::Patients/Create', [
            'identityDocumentTypes' => $identityDocumentTypes,
            'ubigeo'       => $ubigeo,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $update_id = null;

        // Alta rapida: solo el documento, el nombre completo, el sexo y la
        // fecha de nacimiento son obligatorios. El resto queda opcional y se
        // puede completar despues desde la edicion del paciente.
        $this->validate(

            $request,
            [
                'document_type_id'  => 'required',
                // El documento es unico por tipo: antes habia dos claves 'number'
                // y PHP se quedaba solo con la ultima, sin el unique.
                'number'            => [
                    'required',
                    'max:12',
                    Rule::unique('people', 'number')
                        ->where(fn ($query) => $query->where('document_type_id', $request->get('document_type_id'))),
                ],
                'names'             => 'required|max:255',
                'father_lastname'   => 'required|max:255',
                'mother_lastname'   => 'required|max:255',
                'gender'            => 'required|in:M,F',
                'birthdate'         => 'required|date|before_or_equal:today',
                'telephone'         => ['nullable', new PeruMobile()],
                'email'             => [
                    'nullable',
                    'max:255',
                    Rule::unique('people', 'email'),
                    Rule::unique('users', 'email'),
                ],
                'address'           => 'nullable|max:255',
                'ubigeo'            => 'nullable|max:255',
            ]
        );

        // El telefono se guarda siempre en la forma de Salud (9 digitos, sin +51).
        HealthPhoneNumber::normalizeRequest($request);

        // $path = 'img' . DIRECTORY_SEPARATOR . 'imagen-no-disponible.jpeg';
        // $destination = 'uploads' . DIRECTORY_SEPARATOR . 'products';
        $path = $this->storeProfileImage($request, 'uploads/patients');

        $per = Person::create([
            'document_type_id'      => $request->get('document_type_id'),
            'short_name'            => $request->get('names'),
            // array_filter evita espacios dobles cuando falta algun apellido.
            'full_name'             => implode(' ', array_filter([
                $request->get('father_lastname'),
                $request->get('mother_lastname'),
                $request->get('names'),
            ])),
            'description'           => 'Paciente',
            'number'                => $request->get('number'),
            'telephone'             => $request->get('telephone'),
            'email'                 => $request->get('email'),
            'image'                 => $path,
            'address'               => $request->get('address'),
            'is_provider'           => false,
            'is_client'             => true,
            'ubigeo'                => $request->get('ubigeo'),
            'birthdate'             => $request->get('birthdate'),
            'names'                 => $request->get('names'),
            'father_lastname'       => $request->get('father_lastname'),
            'mother_lastname'       => $request->get('mother_lastname'),
            'gender'                => $request->get('gender')
        ]);

        $patient = HealPatient::create([
            'person_id'     => $per->id,
            'patient_code'  => $request->get('number')
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'patient' => $patient->load('person'),
            ]);
        }

        return redirect()->route('heal_patients_create')
            ->with('message', __('Paciente creado con éxito'));
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('health::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        $identityDocumentTypes = DB::table('identity_document_type')->get();

        $ubigeo = District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                'districts.name AS district_name',
                'provinces.name AS province_name',
                'departments.name AS department_name'
            )
            ->get();

        $person = Person::leftJoin('districts', 'ubigeo', 'districts.id')
            ->leftJoin('provinces', 'districts.province_id', 'provinces.id')
            ->leftJoin('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'people.*',
                DB::raw('CONCAT(departments.name,"-",provinces.name,"-",districts.name) AS city')
            )
            ->where('people.id', $id)
            ->first();

        return Inertia::render('Health::Patients/Edit', [
            'identityDocumentTypes' => $identityDocumentTypes,
            'ubigeo'                => $ubigeo,
            'patient'               => $person
        ]);
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request)
    {
        $update_id = $request->get('id');

        $this->validate(

            $request,
            [
                'document_type_id'  => 'required',
                'number'            => [
                    'required',
                    'max:12',
                    Rule::unique('people', 'number')
                        ->where(fn ($query) => $query->where('document_type_id', $request->get('document_type_id')))
                        ->ignore($update_id),
                ],
                // Los mismos opcionales del alta: un paciente registrado sin
                // telefono ni direccion se tiene que poder editar.
                'telephone'         => ['nullable', new PeruMobile()],
                'email'             => 'nullable|max:255',
                'address'           => 'nullable|max:255',
                'ubigeo'            => 'nullable|max:255',
                'birthdate'         => 'required|date',
                'names'             => 'required|max:255',
                'father_lastname'   => 'required|max:255',
                'mother_lastname'   => 'required|max:255',
            ]
        );

        // El telefono se guarda siempre en la forma de Salud (9 digitos, sin +51).
        HealthPhoneNumber::normalizeRequest($request);

        // $path = 'img' . DIRECTORY_SEPARATOR . 'imagen-no-disponible.jpeg';
        // $destination = 'uploads' . DIRECTORY_SEPARATOR . 'products';

        $person = Person::find($update_id);

        $person->document_type_id   = $request->get('document_type_id');
        $person->short_name         = $request->get('names');
        $person->full_name          = $request->get('father_lastname') . ' ' .  $request->get('mother_lastname') . ' ' . $request->get('names');
        $person->number             = $request->get('number');
        $person->telephone          = $request->get('telephone');
        $person->email              = $request->get('email');
        $person->address            = $request->get('address');
        $person->ubigeo             = $request->get('ubigeo');
        $person->birthdate          = $request->get('birthdate');
        $person->names              = $request->get('names');
        $person->father_lastname    = $request->get('father_lastname');
        $person->mother_lastname    = $request->get('mother_lastname');

        $path = $this->storeProfileImage($request, 'uploads/patients');
        if ($path) {
            $person->image = $path;
        }

        $person->save();

        HealPatient::where('person_id', $update_id)->update([
            'patient_code'  => $request->get('number')
        ]);

        // Sin respuesta, Inertia recibe un cuerpo vacio y el formulario no
        // sabe si el cambio se guardo.
        return redirect()->route('heal_patients_edit', $update_id)
            ->with('message', 'Paciente actualizado con éxito');
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $patient = HealPatient::with('person')->findOrFail($id);

        // Baja logica + anonimizacion: la historia clinica y la traza de
        // auditoria se conservan, pero los datos personales dejan de
        // identificar al paciente (politica de retencion de 5 años).
        DB::transaction(function () use ($patient) {
            $person = $patient->person;

            $datosAnteriores = $person ? [
                'full_name' => $person->full_name,
                'number'    => $person->number,
                'email'     => $person->email,
                'telephone' => $person->telephone,
                'address'   => $person->address,
            ] : [];

            if ($person) {
                $person->fill([
                    'short_name'      => 'Paciente',
                    'names'           => 'Paciente',
                    'father_lastname' => 'Anonimizado',
                    'mother_lastname' => '',
                    'full_name'       => 'Paciente anonimizado ' . $person->id,
                    'number'          => 'ANON' . $person->id,
                    'email'           => 'anonimo' . $person->id . '@anonimo.local',
                    'telephone'       => null,
                    'address'         => null,
                    'image'           => null,
                    'description'     => 'Paciente anonimizado por eliminación',
                ])->save();
            }

            $patient->patient_code = 'ANON-' . $patient->id;
            $patient->save();

            // Queda registrado que hubo anonimizacion y que datos se retiraron,
            // sin volver a guardar los valores personales.
            $patient->registrarActividad('anonymized', [
                'motivo'          => 'Eliminación de paciente: baja lógica con anonimización',
                'campos_retirados' => array_keys($datosAnteriores),
            ]);

            // SoftDeletes: se conserva la fila y el evento queda auditado.
            $patient->delete();
        });

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Paciente eliminado y sus datos personales anonimizados.',
            ]);
        }

        return redirect()->route('heal_patients_list')
            ->with('message', 'Paciente eliminado y sus datos personales anonimizados.');
    }

    public function patientPanel($id)
    {
        $patient = HealPatient::with('person')
            ->where('id', $id)
            ->first();

        return Inertia::render('Health::Patients/Panel', [
            'patient' => $patient
        ]);
    }

    public function appointments($id)
    {
        ///citas odontologicas 
        $appointmentsDental = DentAppointment::where('patient_id', $id)->get();

        return response()->json([
            [
                'title' => 'Odontología',
                'icon' => 'dental',
                'model' => DentAppointment::class,
                'appointments' => $appointmentsDental
            ],
        ]);
    }

    public function searchPatient(Request $request)
    {
        $search = $request->get('search');

        // Limite defensivo: el buscador no debe devolver la tabla completa.
        $patients = HealPatient::with('person')
            ->whereHas('person', function ($query) use ($search) {
                $query->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('number', $search);
            })
            ->limit(50)
            ->get();

        if (count($patients) > 0) {
            return response()->json([
                'success' => true,
                'patients' => $patients
            ]);
        } else {
            return response()->json([
                'success' => false
            ]);
        }
    }

    private function storeProfileImage(Request $request, string $destination): ?string
    {
        $image = $request->get('image');

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (is_string($image) && str_starts_with($image, 'data:image')) {
            [$meta, $content] = explode(',', $image, 2);
            preg_match('/data:image\/(?<extension>[^;]+);base64/', $meta, $matches);
            $extension = strtolower($matches['extension'] ?? 'png');
            $extension = $extension === 'jpeg' ? 'jpg' : $extension;

            if (!in_array($extension, $allowedExtensions, true)) {
                return null;
            }

            $fileName = date('YmdHis') . '_' . Str::random(8) . '.' . $extension;
            $path = $destination . '/' . $fileName;

            Storage::disk('public')->put($path, base64_decode($content));

            return $path;
        }

        $file = $request->file('image');
        if (!$file) {
            return null;
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $allowedExtensions, true)) {
            return null;
        }

        $fileName = date('YmdHis') . '_' . Str::random(8) . '.' . $extension;

        return $file->storeAs($destination, $fileName, 'public');
    }
}
