<?php

namespace Modules\Academic\Http\Controllers;

use App\Models\Country;
use App\Models\District;
use App\Models\Industry;
use App\Models\Parameter;
use App\Models\PaymentMethod;
use App\Models\Person;
use App\Models\Product;
use App\Models\User;
use App\Support\PersonProfileData;
use App\Support\PersonUserPersistenceVerifier;
use Carbon\Carbon;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaStudent;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Modules\Academic\Entities\AcaCapRegistration;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Entities\AcaModule;
use Illuminate\Http\RedirectResponse;
use Modules\Academic\Entities\AcaStudentSubscription;
use Modules\Academic\Services\CourseProgressService;
use Modules\Academic\Services\SubscriptionContentPermissions;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Academic\Entities\AcaCertificate;
use Modules\Academic\Entities\AcaContent;
use Modules\Academic\Entities\AcaStudentExam;
use Modules\Academic\Entities\AcaStudentHistory;
use Modules\Academic\Entities\AcaSubscriptionPayment;
use Modules\Academic\Entities\AcaStudentAttendance;
use Modules\Academic\Jobs\SendProfileWebhook;
use Modules\Academic\Entities\AcaStudentParticipation;
use Modules\Academic\Entities\AcaStudentGrade;
use Modules\Onlineshop\Entities\OnliItem;

class AcaStudentController extends Controller
{
    use ValidatesRequests;

    private $ubl;
    private $igv;
    private $top;
    private $icbper;
    private $displayVideo = false;

    /**
     * Display a listing of the resource.
     * @return Renderable
     */

    public function __construct()
    {
        $this->ubl = Parameter::where('parameter_code', 'P000003')->value('value_default');
        $this->igv = Parameter::where('parameter_code', 'P000001')->value('value_default');
        $this->top = Parameter::where('parameter_code', 'P000002')->value('value_default');
        $this->icbper = Parameter::where('parameter_code', 'P000004')->value('value_default');
        $parameterValue = Parameter::where('parameter_code', 'P000019')->value('value_default');
        if($parameterValue){
            $this->displayVideo = ($parameterValue === 'true');
        }

    }

    public function index()
    {
        $students = AcaStudent::with([
            'person.country'
        ])
        ->select('aca_students.*',
            DB::raw('(SELECT COUNT(course_id) FROM aca_cap_registrations WHERE student_id=aca_students.id) as countCourses'),
            DB::raw('(SELECT COUNT(subscription_id) FROM aca_student_subscriptions WHERE student_id=aca_students.id) as countSubscriptions'),
            DB::raw('(SELECT COUNT(course_id) FROM aca_certificates WHERE student_id=aca_students.id) as countCertificates')
        );

        //Filtro de búsqueda
        if (request()->has('search')) {
            $searchTerm = request()->input('search');

            $students->whereHas('person', function ($query) use ($searchTerm) {
                $query->where('full_name', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('email', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('number', '=', $searchTerm);
            });
        }

        // 📌 Ordenamiento
        if (request()->query('sort')) {
            $attribute = request()->query('sort');
            $sort_order = 'ASC';

            if (strncmp($attribute, '-', 1) === 0) {
                $sort_order = 'DESC';
                $attribute = substr($attribute, 1);
            }

            $students->orderBy($attribute, $sort_order);
        } else {
            $students->latest();
        }

        //Paginación
        $students = $students->paginate(12)->onEachSide(2);
        //dd($students);
        return Inertia::render('Academic::Students/List', [
            'students' => $students,
            'filters' => request()->all('search')
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $identityDocumentTypes = DB::table('identity_document_type')->get();
        $industrias = Industry::select('id', 'description')
            ->orderBy('id')
            ->get();
        $professions = DB::table('professions')
            ->orderBy('id')
            ->get();
        $occupations = DB::table('occupations')
            ->orderBy('id')
            ->get();

        $ubigeo = District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                DB::raw("CONCAT(departments.name,'-',provinces.name,'-',districts.name) AS ubigeo_description")
            )
            ->get();

        $countries = Country::orderBy('description')->get();

        return Inertia::render('Academic::Students/Create', [
            'identityDocumentTypes' => $identityDocumentTypes,
            'countries'             => $countries,
            'ubigeo'                => $ubigeo,
            'industrias'            => $industrias,
            'professions'           => $professions,
            'occupations'           => $occupations
        ]);
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $update_id = $request->get('id');
        $user = User::where('person_id', $request->get('id'))->first();
        //dd($request->all());
        $this->validate(
            $request,
            [
                'document_type_id'  => 'required',
                'number'            => 'required|max:12',
                'number'            => 'unique:people,number,' . $update_id . ',id,document_type_id,' . $request->get('document_type_id'),
                'telephone'         => 'required|max:12',
                'email'             => 'required|email|max:255',
                'email'             => 'unique:people,email,' . $update_id . ',id',
                'email'             => 'unique:users,email,' . ($user ? $user->id  : null) . ',id',
                'address'           => 'required|max:255',
                'birthdate'         => 'required|',
                'names'             => 'required|max:255',
                'father_lastname'   => 'required|max:255',
                'mother_lastname'   => 'required|max:255',
                'ubigeo_description'=> 'required|max:255'
            ],
            [
                'email.unique' => 'El email ya esta en uso en usuario o en persona',
                'ubigeo_description.required' => 'La ciudad es nesesaria',
                'ubigeo_description.max' => 'Excede el numero de caracteres permitidos'
            ]
        );

        $country_id = $request->get('country_id') ?? 1;

        if($country_id == 1){
            $this->validate(
                $request,
                [
                    'ubigeo' => 'required|max:255',
                ],
                [
                    'ubigeo.required' => 'La ciudad es nesesaria'
                ]
            );
        }

        $newImage = PersonProfileData::storeNewImage(
            $request,
            'image',
            'uploads/students',
            (string) $request->get('number')
        );

        // Solo se escriben las claves que el formulario trae con valor: sin foto
        // nueva se conserva people.image, y description/catalogos/pais/genero no
        // se borran por no venir. is_provider/is_client no se tocan.
        $personData = [
            'document_type_id'      => $request->get('document_type_id'),
            'short_name'            => $request->get('names'),
            'full_name'             => trim($request->get('father_lastname') . ' ' .  $request->get('mother_lastname') . ' ' . $request->get('names')),
            'number'                => $request->get('number'),
            'telephone'             => $request->get('telephone'),
            'email'                 => $request->get('email'),
            'address'               => $request->get('address'),
            'ubigeo'                => $request->get('ubigeo'),
            'ubigeo_description'    => $request->get('ubigeo_description'),
            'birthdate'             => $request->get('birthdate'),
            'names'                 => trim($request->get('names')),
            'father_lastname'       => trim($request->get('father_lastname')),
            'mother_lastname'       => trim($request->get('mother_lastname')),
        ];

        if ($newImage) {
            $personData['image'] = $newImage;
        }

        $personData = array_merge($personData, PersonProfileData::onlyFilled($request, [
            'description' => 'description',
            'gender'      => 'gender',
            'country_id'  => 'country_id',
        ]));

        foreach ([
            ['input' => 'industry_id', 'idField' => 'industry_id', 'textField' => 'industry'],
            ['input' => 'profession_id', 'idField' => 'profession_id', 'textField' => 'profession'],
            ['input' => 'occupation_id', 'idField' => 'occupation_id', 'textField' => 'ocupacion'],
        ] as $catalogo) {
            if (! $request->exists($catalogo['input'])) {
                continue;
            }

            $value = $request->input($catalogo['input']);
            $personData[$catalogo['idField']] = is_array($value) ? ($value['id'] ?? null) : $value;
            $personData[$catalogo['textField']] = is_array($value) ? ($value['description'] ?? null) : null;
        }

        $per = Person::firstOrNew([
            'document_type_id'      => $request->get('document_type_id'),
            'number'                => $request->get('number'),
        ]);

        $isNewPerson = ! $per->exists;
        $per->fill($personData);

        // Solo al crear la ficha se marca como cliente/alumno; una ficha existente
        // conserva sus marcas de proveedor/cliente.
        if ($isNewPerson) {
            $per->is_client = true;
            $per->is_provider = false;
        }

        $per->save();

        // A un alumno existente no se le resetea la contrasena ni se le borra el
        // avatar: la contrasena inicial solo se asigna al crear el usuario.
        $user = User::firstOrNew(['email' => trim($request->get('email'))]);

        $userData = [
            'name'      => trim($request->get('names')),
            'email'     => trim($request->get('email')),
            'person_id' => $per->id,
        ];

        if ($request->exists('description') && PersonProfileData::hasValue($request->input('description'))) {
            $userData['information'] = $request->get('description');
        }

        if ($newImage) {
            $userData['avatar'] = $newImage;
        }

        if (! $user->exists) {
            $userData['password'] = Hash::make(trim($request->get('number')));
            $userData['local_id'] = 1;
            $userData['tour_completed'] = false;
        }

        $user->fill($userData)->save();

        $user->assignRole('Alumno');

        AcaStudent::updateOrCreate(
            [
                'person_id'     => $per->id
            ],
            [
                'student_code'  => $request->get('number'),
            ]
        );

        // El verificador compara contra la fila persistida: se le pasan solo los
        // campos estables (tour_completed booleano no compara con el 0 de MySQL).
        $expectedUserData = [
            'name' => $userData['name'],
            'email' => $userData['email'],
            'person_id' => $per->id,
        ];

        foreach (['information', 'avatar'] as $field) {
            if (array_key_exists($field, $userData)) {
                $expectedUserData[$field] = $userData[$field];
            }
        }

        PersonUserPersistenceVerifier::verify($per, $user, $personData, $expectedUserData);

        return redirect()->route('aca_students_list')
            ->with('message', __('Estudiante creado con éxito'));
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
                DB::raw("CONCAT(departments.name,'-',provinces.name,'-',districts.name) AS ubigeo_description")
            )
            ->get();

        $student = AcaStudent::join('people', 'person_id', 'people.id')
            ->select(
                'people.*',
                'aca_students.id AS student_id'
            )
            ->where('aca_students.id', $id)
            ->first();

        $industrias = Industry::select('id', 'description')
            ->orderBy('id')
            ->get();
        $professions = DB::table('professions')
            ->orderBy('id')
            ->get();
        $occupations = DB::table('occupations')
            ->orderBy('id')
            ->get();

        $countries = Country::orderBy('description')->get();

        $student->image_preview = $student->image;

        return Inertia::render('Academic::Students/Edit', [
            'identityDocumentTypes' => $identityDocumentTypes,
            'countries'             => $countries,
            'ubigeo'                => $ubigeo,
            'student'               => $student,
            'industrias'            => $industrias,
            'professions'           => $professions,
            'occupations'           => $occupations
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
        $person_id = $request->get('id');
        $student_id = $request->get('student_id');
        $user = User::where('person_id', $person_id)->first();

        $this->validate(

            $request,
            [
                'document_type_id'  => 'required',
                'number' => [
                            'required',
                            'max:12',
                            "unique:people,number,{$person_id},id,document_type_id," . $request->get('document_type_id')
                            ],
                'telephone'         => 'required|max:12',
                'email'             => 'required|email|max:255',
                'email'            => 'unique:people,email,' . $person_id . ',id',
                'birthdate'         => 'required|',
                'names'             => 'required|max:255',
                'father_lastname'   => 'required|max:255',
                'mother_lastname'   => 'required|max:255',
                'ubigeo_description'=> 'required|max:255'
            ],
            [
                'email.unique' => 'El email ya esta en uso en usuario o en persona',
                'ubigeo_description.required' => 'La ciudad es nesesaria',
                'ubigeo_description.max' => 'Excede el numero de caracteres permitidos'
            ]
        );

        if($user){
            $this->validate(
                $request,
                [
                    'email' => 'unique:users,email,' . $user->id . ',id',
                ]
            );
        }

        $country_id = $request->get('country_id') ?? 1;

        if($country_id == 1){
            $this->validate(
                $request,
                [
                    'ubigeo' => 'required|max:255',
                ],
                [
                    'ubigeo.required' => 'La ciudad es nesesaria'
                ]
            );
        }


        $person = Person::find($person_id);

        if (! $person) {
            return redirect()->route('aca_students_list')
                ->with('errorMessage', __('El estudiante no tiene una ficha de persona vinculada.'));
        }

        $newImage = PersonProfileData::storeNewImage(
            $request,
            'image',
            'uploads/students',
            (string) $request->get('number')
        );

        // Actualizacion selectiva: sin foto nueva se conserva people.image y los
        // campos opcionales ausentes no se sobrescriben. is_provider/is_client no
        // se tocan.
        $personData = [
            'document_type_id'      => $request->get('document_type_id'),
            'short_name'            => trim($request->get('names')),
            'full_name'             => trim($request->get('father_lastname') . ' ' .  $request->get('mother_lastname') . ' ' . $request->get('names')),
            'number'                => trim($request->get('number')),
            'telephone'             => $request->get('telephone'),
            'email'                 => trim($request->get('email')),
            'address'               => $request->get('address'),
            'ubigeo'                => $request->get('ubigeo'),
            'ubigeo_description'    => $request->get('ubigeo_description'),
            'birthdate'             => $request->get('birthdate'),
            'names'                 => trim($request->get('names')),
            'father_lastname'       => trim($request->get('father_lastname')),
            'mother_lastname'       => trim($request->get('mother_lastname')),
        ];

        if ($newImage) {
            $personData['image'] = $newImage;
        }

        $personData = array_merge($personData, PersonProfileData::onlyFilled($request, [
            'description' => 'description',
            'gender'      => 'gender',
            'country_id'  => 'country_id',
        ]));

        foreach ([
            ['input' => 'industry_id', 'idField' => 'industry_id', 'textField' => 'industry'],
            ['input' => 'profession_id', 'idField' => 'profession_id', 'textField' => 'profession'],
            ['input' => 'occupation_id', 'idField' => 'occupation_id', 'textField' => 'ocupacion'],
        ] as $catalogo) {
            if (! $request->exists($catalogo['input'])) {
                continue;
            }

            $value = $request->input($catalogo['input']);
            $personData[$catalogo['idField']] = is_array($value) ? ($value['id'] ?? null) : $value;
            $personData[$catalogo['textField']] = is_array($value) ? ($value['description'] ?? null) : null;
        }

        $person->update($personData);

        if ($user) {
            $userData = [
                'name'  => $request->get('names'),
                'email' => $request->get('email'),
            ];

            if ($request->exists('description') && PersonProfileData::hasValue($request->input('description'))) {
                $userData['information'] = $request->get('description');
            }

            if ($newImage) {
                $userData['avatar'] = $newImage;
            }

            $user->update($userData);

            PersonUserPersistenceVerifier::verify($person, $user, $personData, $userData);
        }

        AcaStudent::where('person_id', $person_id)->update([
            'student_code'  => $request->get('number'),
        ]);

        return redirect()->route('aca_students_edit', $student_id)
            ->with('message', __('Estudiante creado con éxito'));
    }

    public function myCourses()
    {

        $user = Auth::user();
        $student = AcaStudent::firstOrCreate(
            ['person_id' => $user->person_id],
            ['student_code' => $user->person?->number ?? (string) $user->id, 'new_student' => false]
        );
        $student_id = $student->id;
        $courses = [];
        $mycourses = [];

        $studentSubscribed = AcaStudentSubscription::where('student_id', $student_id)
            ->activeNow()
            ->first();

        // roles superiores que no sea alumno pueden ver todos los curso
        if ($user->hasAnyRole(['admin', 'Docente', 'Administrador'])) {
            // La vista de Mis Cursos no muestra ningun dato del docente, por eso
            // no se carga teacher.person (evita enviar informacion personal).
            $mycourses = AcaCourse::with('modules.themes.contents')
                ->where('status', true)
                ->with('category')
                ->with('modality')
                ->orderBy('id', 'DESC')
                ->get()
                ->map(function ($course) {
                    $course->can_view = true; // Campo adicional
                    return $course;
                });


        } else {
            //si es un alumno se tiene que verificar que tenga los accesos nesesarios
            $mycourses = $this->getAllCoursesWithAccessStatus();
        }

        // Calcular progreso para todos los cursos (sin importar matrícula)
        $personId = $user->person_id;

        // Solo suman los contenidos que hoy existen: el historial conserva filas
        // de contenidos eliminados que no deben contar para el avance.
        $viewedContentByCourse = app(CourseProgressService::class)
            ->contenidosVistosPorCurso(
                (int) $personId,
                $mycourses->pluck('id')->map(fn ($id) => (int) $id)->all()
            );

        $mycourses = $mycourses->map(function ($course) use ($viewedContentByCourse, $student_id) {
            $course->total_activity = $viewedContentByCourse->get($course->id, 0);
            $course->contents_total = $course->modules->sum(function ($module) {
                return $module->themes->sum(function ($theme) {
                    return $theme->contents->reject(fn($c) => $c->is_file == 4)->count();
                });
            });
            $course->auto_certificate = $course->auto_certificate ?? false;
            $course->certificate_id = null;
            $course->certificate_exists = false;
            if ($course->auto_certificate && $student_id) {
                $cert = AcaCertificate::where('student_id', $student_id)
                    ->where('course_id', $course->id)
                    ->whereNull('module_id')
                    ->first();
                $course->certificate_exists = $cert !== null;
                $course->certificate_id = $cert?->id;
            }
            return $course;
        });

        // Crear certificados retroactivos para cursos completados sin matrícula
        foreach ($mycourses as $course) {
            if ($course->auto_certificate
                && !$course->certificate_exists
                && $course->total_activity >= $course->contents_total
                && $course->contents_total > 0
            ) {
                $this->checkAndCreateCertificate($user->id, $course->id);
                $course->certificate_exists = true;
                $course->certificate_id = AcaCertificate::where('student_id', $student_id)
                    ->where('course_id', $course->id)
                    ->whereNull('module_id')
                    ->value('id');
            }
        }

        // Agrupar cursos
        $grouped = [];

        foreach ($mycourses as $course) {
            if (empty($course->price) || $course->price == 0) {
                $grouped['Cursos gratis'][] = $course;
            } else {
                $grouped[$course->type_description][] = $course;
            }
        }

        // Ordenar alfabéticamente por clave del grupo
        ksort($grouped);

        // Transformar al formato deseado
        $courses = collect($grouped)->map(function ($items, $type_description) {
            return [
                'type_description' => $type_description,
                'courses' => $items,
            ];
        })->values(); // values() para que los índices sean numéricos
        //dd($courses);

        $certificates = AcaCertificate::with('course')
            ->where('student_id', $student_id)
            ->get();

        $today = Carbon::today();
        $progressService = app(CourseProgressService::class);

        $coursesRegistered = AcaCapRegistration::query()
            ->join('aca_courses', 'aca_cap_registrations.course_id', '=', 'aca_courses.id')
            ->where('aca_courses.status', true)
            ->where('aca_cap_registrations.student_id', $student_id)
            ->where(function ($query) use ($today) {
                $query->where('aca_cap_registrations.unlimited', true)
                    ->orWhere(function ($q) use ($today) {
                        $q->where('aca_cap_registrations.unlimited', false)
                            ->whereDate('aca_cap_registrations.date_end', '>=', $today);
                    });
            })
            ->with([
                'course.modules.themes.contents',
                'course.modality',
                'course.category',
            ])
            // Varias filas para el mismo curso (reintentos de pago) se muestran
            // como una sola tarjeta: primero la matricula ilimitada, luego la
            // que vence mas tarde y por ultimo la mas reciente.
            ->orderByDesc('aca_cap_registrations.unlimited')
            ->orderByDesc('aca_cap_registrations.date_end')
            ->orderByDesc('aca_cap_registrations.id')
            ->get()
            ->unique('course_id')
            ->sortBy(fn ($registration) => $registration->course?->description)
            ->values()
            ->map(function ($registration) use ($student_id, $user, $progressService) {
                $course = $registration->course;
                $course->can_view = true;

                // Contenidos vistos: solo los que hoy existen en el curso.
                $course->total_activity = $progressService->contenidosVistos(
                    (int) $user->person_id,
                    (int) $course->id
                );

                // Contenido total del curso: los exámenes no cuentan para el
                // certificado, así que tampoco suman aquí.
                $course->contents_total = $course->modules->sum(function ($module) {
                    return $module->themes->sum(function ($theme) {
                        return $theme->contents->reject(fn ($content) => (int) $content->is_file === 4)->count();
                    });
                });

                // Verificar si el curso tiene auto_certificate
                $course->auto_certificate = $course->auto_certificate ?? false;

                // Verificar si existe certificado (solo de curso, no de módulo)
                $course->certificate_id = null;
                $course->certificate_exists = false;
                $cert = AcaCertificate::where('student_id', $student_id)
                    ->where('course_id', $course->id)
                    ->whereNull('module_id')
                    ->first();
                if ($cert) {
                    $course->certificate_exists = true;
                    $course->certificate_id = $cert->id;
                }

                // Obtener nota del estudiante (solo si no es auto_certificate)
                $course->student_grade = null;
                $course->student_approved = false;
                if (!$course->auto_certificate) {
                    $grade = AcaStudentGrade::where('student_id', $student_id)
                        ->where('course_id', $course->id)
                        ->first();
                    if ($grade) {
                        $course->student_grade = (float) $grade->final_average;
                        $course->student_approved = $grade->approved ?? ($course->student_grade >= 11);
                    }
                }

                return $course;
            });

        ///dd($coursesRegistered);
        return Inertia::render('Academic::Students/Courses', [
            'mycourses' => $mycourses,
            'courses' => $courses,
            'studentSubscribed' => $studentSubscribed,
            'certificates' => $certificates,
            'P000019' => $this->displayVideo,
            'coursesRegistered' => $coursesRegistered,
            'MERCADOPAGO_KEY' => config('services.mercadopago.key')
        ]);
    }

    public function getAllCoursesWithAccessStatus()
    {
        $user = Auth::user();
        $studentId = AcaStudent::where('person_id', $user->person_id)->value('id');

        $today = Carbon::today();

        // 1. Permisos que otorgan las suscripciones activas del alumno: qué
        // categorías de cursos incluye cada plan.
        $subscriptionAccess = SubscriptionContentPermissions::forStudent($studentId);

        // 2. Obtener los IDs de los cursos en los que el estudiante está matriculado
        $registeredCourseIds = AcaCapRegistration::where('student_id', $studentId)
            ->where(function ($query) use ($today) {
                $query->where('unlimited', true) // cursos ilimitados siempre cuentan
                    ->orWhere(function ($q) use ($today) {
                        $q->where('unlimited', false) // explícito: solo cursos no ilimitados
                            ->whereDate('date_end', '>=', $today); // aún vigentes
                    });
            })
            ->pluck('course_id')
            ->toArray();

        // 3. Obtener los IDs de los cursos publicados como producto web activo.
        // Un curso sin producto web no debe ofrecerse: no se puede cobrar en
        // /carrito, que resuelve los items por onli_items.id.
        $webProductCourseIds = OnliItem::query()
            ->whereIn('entitie', ['Modules-Academic-Entities-AcaCourse', AcaCourse::class])
            ->where('status', true)
            ->whereNotNull('item_id')
            ->pluck('item_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // 4. Obtener todos los cursos disponibles
        // Sin teacher.person: el catalogo del alumno solo necesita los datos
        // del curso, no la informacion personal del docente.
        // Solo cursos activos: un curso con Active en falso no se ofrece al alumno.
        $allCourses = AcaCourse::with('modules.themes.contents')
                ->where('status', true)
                ->with('modality')
                ->with('landing:id,course_id,url_slug,is_published')
                ->orderBy('id', 'DESC')
                ->get();

        // 5. Procesar cada curso para determinar 'can_view'
        $coursesWithAccess = $allCourses->map(function ($course) use ($subscriptionAccess, $registeredCourseIds, $webProductCourseIds) {
            $canView = false; // Valor por defecto

            // Condición 3: La suscripción incluye la categoría del curso
            // (cursos/talleres, Programas de Especialización o webinars)
            if (SubscriptionContentPermissions::canAccessCourse($subscriptionAccess, $course->type_description)) {
                $canView = true;
            }
            // Condición 4: Los Programas de Especialización que no entran por
            // la suscripción solo se ven con matrícula
            elseif (SubscriptionContentPermissions::isSpecializationCourse($course->type_description)) {
                $canView = in_array($course->id, $registeredCourseIds);
            }
            // Condición 2: El estudiante está matriculado en el curso
            elseif (in_array($course->id, $registeredCourseIds)) {
                $canView = true;
            }
            // Condición 1: El curso es gratis
            elseif ($course->price == 0 || is_null($course->price)) {
                $canView = true;
            }

            // Un curso sin producto web activo no forma parte del catalogo que
            // se ofrece en la web. Si el alumno ya tiene acceso, se conserva.
            if (! $canView && ! in_array((int) $course->id, $webProductCourseIds, true)) {
                return null;
            }

            // Agrega el campo 'can_view' al objeto del curso
            $course->can_view = $canView;

            // Datos de la landing publica del curso, para poder ofrecer mas
            // informacion cuando el alumno no tiene acceso al contenido.
            $course->url_slug = $course->landing?->url_slug;
            $course->landing_published = (bool) ($course->landing?->is_published);
            $course->unsetRelation('landing');

            return $course;
        })->filter()->values();

        return $coursesWithAccess;
    }

    public function checkCourseAccess(int $studentId, int $courseId): bool
    {
        // Obtener la información del curso
        $course = AcaCourse::find($courseId);

        // Si el curso no existe, no hay acceso.
        if (!$course) {
            return false;
        }

        $subscriptionAccess = SubscriptionContentPermissions::forStudent($studentId);

        // Condición 3: La suscripción incluye la categoría del curso
        if (SubscriptionContentPermissions::canAccessCourse($subscriptionAccess, $course->type_description)) {
            return true;
        }

        // Condición 4: Los Programas de Especialización que no entran por la
        // suscripción requieren matrícula en el programa
        if (SubscriptionContentPermissions::isSpecializationCourse($course->type_description)) {
            return AcaCapRegistration::where('student_id', $studentId)
                ->where('course_id', $courseId)
                ->exists();
        }

        $today = Carbon::today();

        // Condición 2: Si el estudiante está matriculado en este curso, pasa
        $isRegistered = AcaCapRegistration::where('student_id', $studentId)
                                            ->where('course_id', $courseId)
                                            ->where(function ($query) use ($today) {
                                                $query->where('unlimited', true) // cursos ilimitados siempre cuentan
                                                    ->orWhere(function ($q) use ($today) {
                                                        $q->where('unlimited', false) // explícito: solo cursos no ilimitados
                                                            ->whereDate('date_end', '>=', $today); // aún vigentes
                                                    });
                                            })
                                            ->exists();
        if ($isRegistered) {
            return true;
        }

        // Condición 1: Si el curso es gratis, pasa
        if ($course->price == 0 || is_null($course->price)) {
            return true;
        }

        // Si ninguna de las condiciones anteriores se cumple, el estudiante no tiene acceso
        return false;
    }

    public function courseLessons($id)
    {
        return Inertia::render('Academic::Students/Lessons', $this->courseLessonsData((int) $id));
    }

    /**
     * Arma el listado de módulos con el mismo formato que usa el alumno.
     * La vista previa omite la validación de matrícula.
     *
     * @return array<string, mixed>
     */
    public function courseLessonsData(int $id, bool $skipAccessCheck = false): array
    {
        $course = AcaCourse::with(['modules.themes.contents'])->find($id);

        if (! $course) {
            abort(404, 'Curso no encontrado.');
        }

        if (! $skipAccessCheck) {
            $studentId = AcaStudent::where('person_id', Auth::user()->person_id)->value('id');
            $user = Auth::user();
            $isEnrolled = $user->hasAnyRole(['admin', 'Docente', 'Administrador']);

            if ($studentId) {
                $isEnrolled = $this->checkCourseAccess($studentId, $id);
            }

            if (! $isEnrolled) {
                abort(403, 'No tienes acceso a este curso.');
            }
        }

        $courseSummary = [
            'course' => $course->only(['id', 'description']),
            'modules' => [],
        ];

        foreach ($course->modules as $module) {
            $totalThemes = $module->themes->count();
            $totalFiles = 0;
            $totalVideos = 0;

            foreach ($module->themes as $theme) {
                foreach ($theme->contents as $content) {
                    if ($content->is_file == 1 || $content->is_file == 2) {
                        $totalFiles++;
                    } elseif ($content->is_file == 3 || $content->is_file == 5
                        || ($content->is_file == 0 && str_contains((string) $content->content, '<iframe'))) {
                        $totalVideos++;
                    }
                }
            }

            $courseSummary['modules'][] = [
                'id' => $module->id,
                'description' => $module->description,
                'position' => $module->position,
                'total_themes' => $totalThemes,
                'total_files' => $totalFiles,
                'total_videos' => $totalVideos,
            ];
        }

        return ['course' => $courseSummary];
    }

    public function courseLessonThemes($id)
    {
        return Inertia::render('Academic::Students/Themes', $this->courseLessonThemesData((int) $id));
    }

    /**
     * Datos de un módulo con los mismos filtros que ve el alumno.
     *
     * Cuando $preview llega informado no consulta matrículas reales ni
     * historial: usa la simulación elegida y deja los intentos de examen vacíos.
     *
     * @param  array<string, mixed>|null  $preview
     * @return array<string, mixed>
     */
    public function courseLessonThemesData(int $id, ?array $preview = null): array
    {
        $isPreview = $preview !== null;
        $user = Auth::user();
        $studentId = $isPreview
            ? null
            : AcaStudent::where('person_id', $user->person_id)->value('id');
        // En la vista previa se usa un person_id que no existe para no arrastrar
        // el historial real del administrador.
        $personId = $isPreview ? 0 : $user->person_id;

        $module = AcaModule::with([
            'teacher.person',
            'exam' => function ($query) use ($studentId, $isPreview) {
                if ($isPreview) {
                    $query->with('questions.answers');
                } else {
                    $query->with(['student_exams' => function ($query) use ($studentId) {
                        $query->where('student_id', $studentId);
                    }]);
                }
            },
            'mockExam.questions' => function ($query) use ($isPreview) {
                if ($isPreview) {
                    $query->with('answers');
                }
            },
            'mockExam.student_exams' => function ($query) use ($studentId) {
                $query->where('student_id', $studentId);
            },
            'themes' => function ($query) use ($personId, $isPreview) {
                $query->orderBy('position')
                    ->with([
                        'comments.user',
                        'contents' => function ($query) use ($isPreview) {
                            if ($isPreview) {
                                $query->with('exam.questions.answers');
                            }
                        },
                        'student_history' => function ($query) use ($personId) {
                            $query->where('person_id', $personId);
                        },
                    ]);
            },
        ])->findOrFail($id);

        if ($isPreview) {
            $module->exam?->setRelation('student_exams', collect());
            $module->mock_exam?->setRelation('student_exams', collect());
        }

        // Serializar fechas en ISO 8601 con zona horaria (-05:00) para que `new Date()`
        // en el frontend calcule instantes correctos sin importar la zona del navegador.
        if ($module->exam) {
            $module->exam->date_start_iso = $module->exam->date_start ? Carbon::parse($module->exam->date_start)->toIso8601String() : null;
            $module->exam->date_end_iso = $module->exam->date_end ? Carbon::parse($module->exam->date_end)->toIso8601String() : null;
            $module->exam->student_exams->each(function ($se) {
                $se->started_at = $se->started_at ? Carbon::parse($se->started_at)->toIso8601String() : null;
                $se->finished_at = $se->finished_at ? Carbon::parse($se->finished_at)->toIso8601String() : null;
            });
        }
        if ($module->mock_exam) {
            $module->mock_exam->date_start_iso = $module->mock_exam->date_start ? Carbon::parse($module->mock_exam->date_start)->toIso8601String() : null;
            $module->mock_exam->date_end_iso = $module->mock_exam->date_end ? Carbon::parse($module->mock_exam->date_end)->toIso8601String() : null;
            $module->mock_exam->student_exams->each(function ($se) {
                $se->started_at = $se->started_at ? Carbon::parse($se->started_at)->toIso8601String() : null;
                $se->finished_at = $se->finished_at ? Carbon::parse($se->finished_at)->toIso8601String() : null;
            });
        }

        $course = AcaCourse::with('teacher.person')->where('id', $module->course_id)
            ->first();

        $courseModules = AcaModule::where('course_id', $module->course_id)
            ->orderByRaw('position IS NULL')
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'description', 'position']);
        $currentModuleIndex = $courseModules->search(function ($courseModule) use ($module) {
            return (int) $courseModule->id === (int) $module->id;
        });
        $previousModule = $currentModuleIndex !== false && $currentModuleIndex > 0
            ? $courseModules->get($currentModuleIndex - 1)
            : null;
        $nextModule = $currentModuleIndex !== false ? $courseModules->get($currentModuleIndex + 1) : null;

        $isEnrolled = false;
        $contentPermissions = SubscriptionContentPermissions::forStudent(null);
        $isMatriculated = false;
        $isSpecializationCourse = strcasecmp($course->type_description, 'Programas de Especialización') === 0;

        if ($isPreview) {
            $isEnrolled = true;
            $contentPermissions = $preview['permissions'] ?? $contentPermissions;
            $isMatriculated = (bool) ($preview['is_matriculated'] ?? false);
        } else {
            $user = Auth::user();
            if ($user->hasAnyRole(['admin', 'Docente', 'Administrador'])) {
                $isEnrolled = true;
            }

            if ($studentId) {
                $isEnrolled = $this->checkCourseAccess($studentId, $course->id);
                $contentPermissions = SubscriptionContentPermissions::forStudent($studentId);
                $isMatriculated = AcaCapRegistration::where('student_id', $studentId)
                    ->where('course_id', $course->id)
                    ->exists();
            }

            // Denegar acceso si no está matriculado y el curso no es gratis
            if (! $isEnrolled) {
                abort(403, 'No tienes acceso a este curso.');
            }
        }

        $canSeeAllContents = $isPreview
            ? (bool) ($preview['show_all'] ?? false)
            : $user->hasAnyRole(['admin', 'Docente', 'Administrador']);

        // Filtrar contenido según reglas de acceso. Se usa setRelation para que
        // Eloquent serialice la colección filtrada y no la relación original.
        $module->themes->each(function ($theme) use ($contentPermissions, $isMatriculated, $isSpecializationCourse, $canSeeAllContents) {
            $contents = $theme->contents->filter(function ($content) use ($contentPermissions, $isMatriculated, $isSpecializationCourse, $canSeeAllContents) {
                return $this->canViewStudentContent($content, $contentPermissions, $isMatriculated, $isSpecializationCourse, $canSeeAllContents);
            })->values();

            $theme->setRelation('contents', $contents);
        });

        // Recalcular progreso después del filtrado. En la vista previa el
        // progreso se calcula en el navegador para no tocar el historial real.
        // Solo cuentan los contenidos habilitados que siguen existiendo: el
        // historial puede incluir contenidos borrados o que hoy no se muestran.
        $module->themes->each(function ($theme) use ($isPreview) {
            $habilitados = $theme->contents
                ->reject(fn ($c) => (int) $c->is_file === 4)
                ->pluck('id')
                ->map(fn ($id) => (int) $id);
            $totalContents = $habilitados->count();
            $viewedContents = $isPreview
                ? 0
                : $theme->student_history
                    ->pluck('content_id')
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->intersect($habilitados)
                    ->count();
            $theme->progress = $totalContents > 0
                ? (int) min(100, round(($viewedContents / $totalContents) * 100))
                : 0;
        });

        return [
            'course' => $course,
            'module' => $module,
            'previousModule' => $previousModule,
            'nextModule' => $nextModule,
            'canViewSpecializationZooms' => $contentPermissions[SubscriptionContentPermissions::CAN_VIEW_SPECIALIZATION_ZOOMS],
            'canViewSpecializationWebinars' => $contentPermissions[SubscriptionContentPermissions::CAN_VIEW_SPECIALIZATION_WEBINARS],
            'isSpecializationCourse' => $isSpecializationCourse,
        ];
    }

    /**
     * Mismas reglas de visibilidad que aplica el alumno a cada contenido.
     *
     * @param  array<string, bool>  $contentPermissions
     */
    private function canViewStudentContent(
        AcaContent $content,
        array $contentPermissions,
        bool $isMatriculated,
        bool $isSpecializationCourse,
        bool $canSeeAllContents
    ): bool {
        if ($canSeeAllContents) {
            return true;
        }

        // Zoom/Meet (is_file = 3)
        if ($content->is_file == 3) {
            // En Programas de Especialización solo lo ven los matriculados
            // o las suscripciones con el permiso habilitado.
            if ($isSpecializationCourse && ! $isMatriculated && ! $contentPermissions[SubscriptionContentPermissions::CAN_VIEW_SPECIALIZATION_ZOOMS]) {
                return false;
            }

            return true;
        }

        // Webinars (is_file = 5)
        if ($content->is_file == 5) {
            // Matriculados NO ven webinars (ellos tienen Zoom/Meet en vivo)
            if ($isMatriculated) {
                return false;
            }

            // En Programas de Especialización solo con el permiso habilitado
            if ($isSpecializationCourse) {
                return $contentPermissions[SubscriptionContentPermissions::CAN_VIEW_SPECIALIZATION_WEBINARS];
            }

            return true;
        }

        // Todo lo demás (videos, PDFs, links, exámenes) siempre visible
        return true;
    }

    public function invoice($id, $installments = 'not')
    {
        // Se envía el catálogo de medios de pago de todas las monedas (cada uno
        // con su currency_type_id); la vista filtra según la moneda elegida.
        $payments = app(\Modules\Treasury\Services\TreasuryPaymentMethodService::class)->forSales(null, null);
        $exchangeRateService = app(\Modules\Sales\Services\ExchangeRateService::class);
        $saleDocumentTypes = DB::table('sale_document_types')->whereIn('sunat_id', ['01', '03'])->get();

        $services = Product::where('is_product', false)->get();
        $courses = AcaCourse::where('status', true)
            ->where(function ($query) {
                $query->whereNotNull('price')->where('price', '>', 0);
            })
            ->get();

        $registrationCourses = AcaCapRegistration::query()
            ->select('aca_cap_registrations.*')
            ->join('aca_courses', 'aca_courses.id', '=', 'aca_cap_registrations.course_id')
            ->with(['course', 'salenote'])
            ->where('aca_cap_registrations.student_id', $id)
            ->where(function ($query) {
                $query->where(function($qDoc){
                    $qDoc->whereNull('aca_cap_registrations.document_id')
                        ->whereNull('aca_cap_registrations.sale_note_id');
                })->orWhere(function ($qCre) {
                        $qCre->where('aca_cap_registrations.payment_installments', true)
                            ->whereColumn('aca_cap_registrations.advancement', '<', 'aca_courses.price');
                    });
            })
            ->whereNotNull('aca_courses.price')
            ->where('aca_courses.price', '>', 0)
            ->get();


        // 1. Obtener suscripciones principales pendientes de pago
        $subscriptionsMain = AcaStudentSubscription::with(['subscription'])
            ->where('student_id', $id)
            ->whereNull('onli_sale_id')
            ->whereNull('xdocument_id')
            ->whereNull('xsale_note_id')
            ->get()
            ->map(function ($item) {
                $item->is_main_table = true; // Flag para identificar procedencia
                return $item;
            });

        // 2. Obtener reactivaciones pendientes de pago
        $subscriptionsReactivated = AcaSubscriptionPayment::with(['subscription'])
            ->where('student_id', $id)
            ->whereNull('document_id')
            ->get()
            ->map(function ($item) {
                $item->is_main_table = false; // Flag para identificar procedencia
                return $item;
            });

        // 3. Unir y filtrar según la regla de negocio
        $finalSubscriptions = $subscriptionsMain->concat($subscriptionsReactivated)
            ->groupBy('subscription_id') // Agrupamos por el ID de la suscripción
            ->flatMap(function ($group) {
                // Buscamos si en este grupo la suscripción principal tiene renewals en true
                $mainRecord = $group->firstWhere('is_main_table', true);

                if ($mainRecord) {
                    if ($mainRecord->renewals) {
                        // SI RENEWALS ES TRUE: Solo mostramos las reactivaciones (quitar la principal)
                        return $group->where('is_main_table', false);
                    } else {
                        // SI RENEWALS ES FALSE: Solo mostramos la principal
                        return $group->where('is_main_table', true);
                    }
                }

                return $group; // Si no hay registro principal, devolver lo que haya
            });


        $standardIdentityDocument = DB::table('identity_document_type')->get();

        $ubigeo = District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                'districts.name AS district_name',
                'provinces.name AS province_name',
                'departments.name AS department_name',
                DB::raw("CONCAT(departments.name,'-',provinces.name,'-',districts.name) AS city_name")
            )
            ->get();

        return Inertia::render('Academic::Students/Invoice', [
            'payments' => $payments,
            'saleDocumentTypes' => $saleDocumentTypes,
            'student' => AcaStudent::with('person')->where('id', $id)->first(),
            'services' => $services,
            'courses' => $courses,
            'taxes' => array(
                'igv' => $this->igv,
                'icbper' => $this->icbper
            ),
            'registrationCourses' => $registrationCourses,
            'subscriptions' => $finalSubscriptions,
            'standardIdentityDocument' => $standardIdentityDocument,
            'departments'       => $ubigeo,
            'installments'  => $installments,
            'subscriptionsReactivated' => $subscriptionsReactivated,
            'multiCurrency' => [
                'enabled' => $exchangeRateService->isMultiCurrencyEnabled(),
                'currencies' => $exchangeRateService->getEnabledCurrencies(),
            ],
        ]);
    }

    public function getCourses(Request $request)
    {
        $student = AcaStudent::where('person_id', $request->id)->first();
        $mycourses = $student->registrations()
            ->with(['course.modality', 'course.teachers.teacher.person'])
            ->get();

        $allcourses = [];

        if (empty($mycourses)) {
            $allcourses = AcaCourse::with('teachers.teacher.person')
                ->with('modality')
                ->get();
        } else {
            $ids = $mycourses->pluck('course_id')->toArray();
            $allcourses = AcaCourse::with('teachers.teacher.person')
                ->with('modality')
                ->whereNotIn('id', $ids)
                ->get();
        }


        return response()->json([
            'mycourses' => $mycourses,
            'allcourses' => $allcourses
        ]);
    }

    public function startStudentFree(Request $request): RedirectResponse
    {
        $type = $request->get('subscription');
        $user = Auth::user();
        $person_id = $user->person_id;
        $per = null;
        if ($person_id) {
            $per = Person::find($person_id);

            $user->assignRole('Alumno');

            AcaStudent::updateOrCreate(
                [
                    'person_id'     => $per->id
                ],
                [
                    'student_code'  => $per->number,
                    'new_student' => false
                ]
            );

            // Suscripcion gratis: cuenta como compra terminada y se envia a n8n el mismo
            // payload con los cursos en 'cursos'. Solo sale si la persona ya tenia su
            // cuenta con el perfil completado; si es la primera vez, el aviso sale al
            // terminar su perfil obligatorio.
            SendProfileWebhook::dispatchCompraOnce(
                'compra:suscripcion:'.$per->id.':'.($type ?? ''),
                (int) $per->id
            );

            return to_route('dashboard');
        } else {
            return to_route('profile.edit');
        }
    }


    public function import(Request $request)
    {
        try {
            // Validar el archivo
            $request->validate([
                'file' => 'required|mimes:xlsx,xls',
            ]);

            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            DB::beginTransaction();

            $totalRows = count($rows) - 1; // Total de filas a procesar

            // Usar una clave única para el progreso
            $importKey = uniqid();

            // Iniciar el progreso en 0
            Cache::put($importKey, 0);

            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }

                if (array_filter($row) === []) {
                    continue; // Ignorar filas completamente vacías
                }

                $cont = $index + 1;

                // Validar datos obligatorios
                if (!isset($row[0]) || !isset($row[1]) || !isset($row[4]) || !isset($row[9]) || trim($row[0]) === '' || trim($row[1]) === '' || trim($row[4]) === '' || trim($row[9]) === '') {
                    throw new \Exception("Fila {$cont}: Faltan datos obligatorios.");
                }

                // Validar cada campo con detalles específicos
                if (!$row[0]) {
                    throw new \Exception("Fila {$cont}: El campo 'Nombre completo' (columna A) es obligatorio.");
                }

                if (!$row[1]) {
                    throw new \Exception("Fila {$cont}: El campo 'Número' (columna B) es obligatorio.");
                }
                $dni = $row[1];
                if (Person::where('number', $dni)->exists()) {
                    throw new \Exception("Fila {$cont}: Número de identificación ya registrado ({$dni}).");
                }
                $fechaExcel = $row[2]; // Fecha en formato d/m/Y

                // Validar fecha con strtotime
                if (strtotime($fechaExcel) !== false) {
                    $fechaMysql = Carbon::parse($fechaExcel)->format('Y-m-d');
                } else {
                    throw new \Exception("Fila {$cont}: Formato de fecha no válido: {$fechaExcel}");
                }

                $fechaMysql = Carbon::parse($fechaExcel)->format('Y-m-d');

                if (!$row[4]) {
                    throw new \Exception("Fila {$cont}: El campo 'Correo electrónico' (columna E) es obligatorio.");
                }
                $email = trim($row[4]); // Eliminar espacios al inicio y al final

                // Opcional: eliminar caracteres no visibles
                $email = preg_replace('/[^\P{C}\n]+/u', '', $email);

                // Validar el correo
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \Exception("Fila {$index}: El correo '{$email}' no es válido.");
                }

                if (Person::where('email', $email)->exists()) {
                    throw new \Exception("Fila {$cont}: Email ya registrado ({$email}).");
                }

                if (!isset($row[9]) || !$row[9]) {
                    throw new \Exception("Fila {$cont}: El campo 'Género' (columna J) es obligatorio.");
                }
                // Validar género
                $genero = trim(strtoupper($row[9]));
                if (!in_array($genero, ['M', 'F'])) {
                    throw new \Exception("Fila {$cont}: El campo 'Género' (columna J) debe ser 'M = Masculino' o 'F = Femenino'. Valor encontrado: '{$genero}'");
                }

                // Crear registro en la base de datos
                $person = Person::create([
                    'document_type_id' => 1,
                    'full_name' => trim($row[0]),
                    'number' => trim($row[1]),
                    'birthdate' => $fechaMysql,
                    'telephone' => $row[3],
                    'email' => trim($row[4]),
                    'company' => $row[5],
                    'industry' => $row[6],
                    'ocupacion' => $row[7],
                    'profession' => $row[8],
                    'gender' => $row[9],
                    'is_provider' => false,
                    'is_client' => true
                ]);

                $userData = [
                    'name' => trim($row[0]),
                    'local_id' => 1,
                    'person_id' => $person->id,
                    'status' => true,
                ];

                // Solo se asigna la contrasena inicial si el usuario es nuevo.
                $user = User::firstOrNew(['email' => trim($row[4])]);
                if (! $user->exists) {
                    $userData['password'] = Hash::make(trim($row[1]));
                }
                $user->fill($userData)->save();

                $expectedPersonData = [
                    'document_type_id' => 1,
                    'number' => trim($row[1]),
                    'full_name' => trim($row[0]),
                    'birthdate' => $fechaMysql,
                    'telephone' => $row[3],
                    'email' => trim($row[4]),
                    'company' => $row[5],
                    'industry' => $row[6],
                    'ocupacion' => $row[7],
                    'profession' => $row[8],
                    'gender' => $row[9],
                    'is_provider' => false,
                    'is_client' => true,
                ];
                $expectedUserData = [
                    'name' => trim($row[0]),
                    'email' => trim($row[4]),
                    'local_id' => 1,
                    'status' => true,
                    'person_id' => $person->id,
                ];

                $student = AcaStudent::firstOrCreate(
                    [
                        'person_id' => $person->id,
                        'student_code' => trim($row[1]),
                    ],
                    [
                        'new_student' => true
                    ]
                );

                PersonUserPersistenceVerifier::verify($person, $user, $expectedPersonData, $expectedUserData);

                // Actualizar el progreso en la caché
                $currentProgress = (($index + 1) / $totalRows) * 100;
                Cache::put($importKey, $currentProgress);
            }

            DB::commit();

            // Al finalizar, actualizar el progreso al 100%
            Cache::put($importKey, 100);

            return response()->json([
                'message' => 'Archivo importado exitosamente.',
                'importKey' => $importKey, // Devolver la clave para que se pueda consultar el progreso
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error de importación: {$e->getMessage()}");

            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }



    public function getProgress($importKey)
    {
        // Obtener el progreso desde la caché
        $progress = Cache::get($importKey, 0);

        return response()->json(['progress' => $progress]);
    }


    public function importByCourse(Request $request)
    {
        $student = $request->get('student');
        $course_id = $request->get('course_id');
        $index = $request->get('index');
        $modality_id = $request->get('modality_id');

        $cont = $index + 1;

        try {
            if (!isset($student[0]) || !isset($student[1]) || !isset($student[4]) || !isset($student[9]) || trim($student[0]) === '' || trim($student[1]) === '' || trim($student[4]) === '' || trim($student[9]) === '') {
                throw new \Exception("Fila {$cont}: Faltan datos obligatorios. (Todos los campos son obligatorios)");
            }

            // Validar cada campo con detalles específicos
            if (!$student[0]) {
                throw new \Exception("Fila {$cont}: El campo 'Nombre completo' (columna A) es obligatorio.");
            }

            if (!$student[1]) {
                throw new \Exception("Fila {$cont}: El campo 'Número' (columna B) es obligatorio.");
            }
            $dni = $student[1];
            // if (Person::where('number', $dni)->exists()) {
            //     throw new \Exception("Fila {$cont}: Número de identificación ya registrado ({$dni}).");
            // }
            $fechaExcel = $student[2]; // Fecha en formato d/m/Y

            // Validar fecha con strtotime
            if (strtotime($fechaExcel) !== false) {
                $fechaMysql = Carbon::parse($fechaExcel)->format('Y-m-d');
            } else {
                throw new \Exception("Fila {$cont}: Formato de fecha no válido: {$fechaExcel}");
            }

            $fechaMysql = Carbon::parse($fechaExcel)->format('Y-m-d');

            if (!$student[4]) {
                throw new \Exception("Fila {$cont}: El campo 'Correo electrónico' (columna E) es obligatorio.");
            }
            $email = trim($student[4]); // Eliminar espacios al inicio y al final

            // Opcional: eliminar caracteres no visibles
            $email = preg_replace('/[^\P{C}\n]+/u', '', $email);

            // Validar el correo
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \Exception("Fila {$index}: El correo '{$email}' no es válido.");
            }

            // if (Person::where('email', $email)->exists()) {
            //     throw new \Exception("Fila {$cont}: Email ya registrado ({$email}).");
            // }

            if (!isset($student[9]) || !$student[9]) {
                throw new \Exception("Fila {$cont}: El campo 'Género' (columna J) es obligatorio.");
            }
            // Validar género
            $genero = trim(strtoupper($student[9]));
            if (!in_array($genero, ['M', 'F'])) {
                throw new \Exception("Fila {$cont}: El campo 'Género' (columna J) debe ser 'M = Masculino' o 'F = Femenino'. Valor encontrado: '{$genero}'");
            }


            // Crear registro en la base de datos
            $personData = [
                    'document_type_id' => 1,
                    'number' => trim($student[1]),
                    'full_name' => trim($student[0]),
                    'birthdate' => $fechaMysql,
                    'telephone' => $student[3],
                    'email' => trim($student[4]),
                ];

            // Las columnas opcionales vacias ('-') no se escriben: una reimportacion
            // no borra empresa, industria, ocupacion, profesion ni genero ya guardados.
            foreach (['company' => 5, 'industry' => 6, 'ocupacion' => 7, 'profession' => 8, 'gender' => 9] as $column => $index) {
                $value = $student[$index] ?? null;
                if ($value !== null && trim($value) !== '' && trim($value) !== '-') {
                    $personData[$column] = trim($value);
                }
            }

            $person = Person::updateOrCreate(
                [
                    'document_type_id' => 1,
                    'number' => trim($student[1]),
                ],
                $personData
            );

            $userData = [
                'name' => trim($student[0]),
                'email' => trim($student[4]),
                'local_id' => 1,
                'person_id' => $person->id,
                'status' => true,
            ];

            // La contrasena inicial solo se asigna al crear el usuario; una
            // reimportacion no debe resetearla.
            $user = User::firstOrNew(['email' => trim($student[4])]);
            if (! $user->exists) {
                $userData['password'] = Hash::make(trim($student[1]));
            }
            $user->fill($userData)->save();

            $student = AcaStudent::firstOrCreate(
                [
                    'person_id' => $person->id,
                    'student_code' => trim($student[1])
                ],
                [
                    'new_student' => true
                ]
            );

            AcaCapRegistration::firstOrCreate([
                'student_id' => $student->id,
                'course_id' => $course_id
            ], [
                'status' => true,
                'modality_id' => $modality_id
            ]);

            PersonUserPersistenceVerifier::verify(
                $person,
                $user,
                $personData,
                [
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'local_id' => 1,
                    'person_id' => $person->id,
                    'status' => true,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => "Se registro correctamente",
            ]);
        } catch (\Exception $e) {

            //Log::error("Error de importación: {$e->getMessage()}");

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    public function getCertificates()
    {

        // Verificar si el usuario tiene el rol de "Alumno"
        if (!Auth::user()->hasRole('Alumno')) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver estos datos.'
            ], 403);
        }

        // Obtener el student_id del usuario autenticado
        $student_id = AcaStudent::where('person_id', Auth::user()->person_id)->value('id');

        // Obtener los certificados del estudiante
        $certificates = AcaCertificate::with('course')
            ->where('student_id', $student_id)
            ->get();

        $items = [];
        if ($certificates) {
            $items = $certificates;
        }

        return response()->json([
            'success' => true,
            'certificates' => $items,
        ], 200);
    }

    public function historyStore(Request $request)
    {
        $userId = Auth::id();
        $courseId = $request->get('course_id');

        AcaStudentHistory::create([
            'user_id' => $userId,
            'person_id' => Auth::user()->person_id,
            'course_id' => $courseId,
            'module_id' => $request->get('module_id'),
            'theme_id' => $request->get('theme_id'),
            'content_id' => $request->get('content_id'),
            'type_content' => $request->get('type_content')
        ]);

        $this->checkAndCreateCertificate($userId, $courseId);
    }

    private function checkAndCreateCertificate($userId, $courseId)
    {
        $student = AcaStudent::firstOrCreate(
            ['person_id' => Auth::user()->person_id],
            ['student_code' => Auth::user()->person?->number ?? (string) Auth::id(), 'new_student' => false]
        );

        $course = AcaCourse::find($courseId);
        if (!$course || !$course->auto_certificate) return;

        // El historial puede apuntar a contenidos que se borraron o se
        // reemplazaron; solo cuentan los contenidos vigentes del curso.
        $progressService = app(CourseProgressService::class);
        $contentsViewed = $progressService->contenidosVistos((int) Auth::user()->person_id, (int) $courseId);
        $totalContents = $progressService->totalContenidos((int) $courseId);

        if ($contentsViewed >= $totalContents && $totalContents > 0) {
            $registration = AcaCapRegistration::where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->first();

            AcaCertificate::firstOrCreate(
                ['student_id' => $student->id, 'course_id' => $courseId],
                [
                    'student_id' => $student->id,
                    'course_id' => $courseId,
                    'registration_id' => $registration?->id,
                    'image' => null,
                    'content' => null,
                ]
            );
        }
    }

    public function getSubscriptionStatuses()
    {
        $allSubscriptions = collect(); // Colección para almacenar todas las suscripciones con sus mensajes

        // --- 1. Suscripciones a punto de vencer (en los próximos 7 días) ---

        // Vence HOY
        $today = Carbon::now()->startOfDay();
        $endOfToday = Carbon::now()->endOfDay();
        $expiringToday = AcaStudentSubscription::with('student.person')
            ->whereBetween('date_end', [$today, $endOfToday])
            ->where('status', true)
            ->get()
            ->each(function ($subscription) {
                $subscription->number_days = 0;
                $subscription->expiration_message = 'Termina hoy';
            });

        $allSubscriptions = $allSubscriptions->concat($expiringToday);

        // Vence en 1 día (mañana)
        $tomorrowStart = Carbon::now()->addDays(1)->startOfDay();
        $tomorrowEnd = Carbon::now()->addDays(1)->endOfDay();
        $expiringTomorrow = AcaStudentSubscription::with('student.person')
            ->whereBetween('date_end', [$tomorrowStart, $tomorrowEnd])
            ->where('status', true)
            ->get()
            ->each(function ($subscription) {
                $subscription->number_days = 1;
                $subscription->expiration_message = 'Termina en 1 día';
            });
        $allSubscriptions = $allSubscriptions->concat($expiringTomorrow);

        // Vence en 6 días (específico para tu ejemplo, puedes ajustar el rango)
        // Esto sería entre el inicio del día +2 y el final del día +6
        $dayTwoStart = Carbon::now()->addDays(2)->startOfDay();
        $daySixEnd = Carbon::now()->addDays(15)->endOfDay();
        $expiringInSixDays = AcaStudentSubscription::with('student.person')
            ->whereBetween('date_end', [$dayTwoStart, $daySixEnd])
            ->where('status', true)
            ->get()
            ->each(function ($subscription) {
                // Aquí calculamos cuántos días faltan para ser más precisos
                $daysRemaining = Carbon::now()->startOfDay()->diffInDays($subscription->date_end, false);
                $subscription->number_days = $daysRemaining;
                $subscription->expiration_message = "Termina en {$daysRemaining} días";
            });

        $allSubscriptions = $allSubscriptions->concat($expiringInSixDays);


        // --- 2. Suscripciones Vencidas ---

        // Venció hace 1 día
        $oneDayAgoStart = Carbon::now()->subDays(1)->startOfDay();
        $oneDayAgoEnd = Carbon::now()->subDays(1)->endOfDay();
        $expiredOneDayAgo = AcaStudentSubscription::with('student.person')
            ->whereBetween('date_end', [$oneDayAgoStart, $oneDayAgoEnd])
            ->where('status', false) // Asumiendo que false es "vencido"
            ->get()
            ->each(function ($subscription) {
                $subscription->number_days = -1;
                $subscription->expiration_message = 'Terminó hace 1 día';
            });
        $allSubscriptions = $allSubscriptions->concat($expiredOneDayAgo);


        // Venció hace 2 días
        $twoDaysAgoStart = Carbon::now()->subDays(2)->startOfDay();
        $twoDaysAgoEnd = Carbon::now()->subDays(2)->endOfDay();
        $expiredTwoDaysAgo = AcaStudentSubscription::with('student.person')
            ->whereBetween('date_end', [$twoDaysAgoStart, $twoDaysAgoEnd])
            ->where('status', false)
            ->get()
            ->each(function ($subscription) {
                $subscription->number_days = -2;
                $subscription->expiration_message = 'Terminó hace 2 días';
            });
        $allSubscriptions = $allSubscriptions->concat($expiredTwoDaysAgo);

        // Si quieres capturar todas las demás que están simplemente "vencidas" (antes de 2 días)
        $twoMonthsAgo = Carbon::now()->subMonths(2)->startOfDay();
        $moreThanTwoDaysAgo = Carbon::now()->subDays(2)->startOfDay();
        $expiredBeforeTwoDaysAgo = AcaStudentSubscription::with('student.person')
            ->where('date_end', '<', $moreThanTwoDaysAgo)
            ->where('date_end', '>=', $twoMonthsAgo)  // Solo las que NO tengan más de 2 meses
            ->where('status', false)
            ->get()
            ->each(function ($subscription) {
                // Calcular días exactos transcurridos si es necesario, o un mensaje genérico
                $daysAgo = Carbon::now()->startOfDay()->diffInDays($subscription->date_end, true); // true para valor absoluto
                $subscription->number_days = -$daysAgo;
                $subscription->expiration_message = "Terminó hace {$daysAgo} días";
            });
        $allSubscriptions = $allSubscriptions->concat($expiredBeforeTwoDaysAgo);


        // Puedes ordenar la colección final si lo deseas, por ejemplo, por fecha de fin
        $allSubscriptions = $allSubscriptions->sortBy('date_end')->values(); // .values() para reindexar el array
        //dd($allSubscriptions);
        return response()->json($allSubscriptions);
    }

    public function destroy($id){
        $message = null;
        $success = false;

        try {
            // Usamos una transacción para asegurarnos de que la operación se realice de manera segura.
            DB::beginTransaction();

            $tea = AcaStudent::findOrFail($id);
            $person_id = $tea->person_id;
            // Verificamos si existe.
            $per = Person::findOrFail($person_id);
            $tea->delete();
            // Si no hay detalles asociados, eliminamos.
            $per->delete();
            // Si todo ha sido exitoso, confirmamos la transacción.
            DB::commit();

            $message =  'Estudiante eliminada correctamente';
            $success = true;
        } catch (\Exception $e) {
            // Si ocurre alguna excepción durante la transacción, hacemos rollback para deshacer cualquier cambio.
            DB::rollback();
            $success = false;
            $message = $e->getMessage();
        }

        return response()->json([
            'success' => $success,
            'message' => $message
        ]);
    }

    /**
     * Mostrar vista de Mis Asistencias del estudiante
     */
    public function studentAttendances()
    {
        // Obtener estudiante autenticado
        $student = AcaStudent::where('person_id', Auth::user()->person_id)->first();

        if (!$student) {
            return redirect()->route('aca_mycourses');
        }

        // Obtener cursos donde está matriculado el estudiante
        $registrations = AcaCapRegistration::with(['course'])
            ->where('student_id', $student->id)
            ->where('status', true)
            ->get();

        $courses = $registrations->map(function ($reg) {
            return [
                'id' => $reg->course->id,
                'description' => $reg->course->description,
            ];
        });

        return Inertia::render('Academic::Students/StudentAttendances', [
            'courses' => $courses,
        ]);
    }

    /**
     * Buscar asistencia del estudiante
     */
    public function searchStudentAttendances(Request $request)
    {
        // Obtener estudiante autenticado
        $student = AcaStudent::where('person_id', Auth::user()->person_id)->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Estudiante no encontrado'
            ], 404);
        }

        $courseId = $request->get('course_id');
        $dateStart = $request->get('date_start');
        $dateEnd = $request->get('date_end');

        // Consulta base
        $query = AcaStudentAttendance::with(['module', 'content'])
            ->where('student_id', $student->id);

        // Filtro por curso
        if ($courseId) {
            $query->where('course_id', $courseId);
        }

        // Filtro por fecha inicio
        if ($dateStart) {
            $query->whereDate('registered_at', '>=', $dateStart);
        }

        // Filtro por fecha fin
        if ($dateEnd) {
            $query->whereDate('registered_at', '<=', $dateEnd);
        }

        // Ordenar por fecha más reciente
        $attendances = $query->orderBy('registered_at', 'desc')->get();

        // Obtener participaciones del estudiante para este curso
        $participationsQuery = AcaStudentParticipation::where('student_id', $student->id);
        if ($courseId) {
            $participationsQuery->where('course_id', $courseId);
        }
        $participations = $participationsQuery->get();

        // Crear mapa de participaciones con clave module_id-content_id
        $participationsMap = [];
        foreach ($participations as $p) {
            $key = $p->module_id . '-' . $p->content_id;
            $participationsMap[$key] = $p->participation_score;
        }

        // Transformar datos para la vista
        $data = $attendances->map(function ($attendance) use ($participationsMap) {
            // Obtener el tema a través del contenido
            $themeDescription = null;
            if ($attendance->content && $attendance->content->theme) {
                $themeDescription = $attendance->content->theme->description;
            }

            // Calcular nota de participación
            $key = ($attendance->module_id ?? '') . '-' . ($attendance->content_id ?? '');
            $hasParticipation = isset($participationsMap[$key]);
            $participationScore = null;

            if ($hasParticipation) {
                // Si tiene participación registrada, usar esa nota
                $participationScore = $participationsMap[$key];
            } elseif ($attendance->registered_at) {
                // Si no tiene participación pero asistió, nota = 12
                $participationScore = 12;
            } else {
                // Si no tiene participación y no asistió, nota = 0
                $participationScore = 0;
            }

            return [
                'id' => $attendance->id,
                'module' => $attendance->module ? [
                    'id' => $attendance->module->id,
                    'description' => $attendance->module->description,
                ] : null,
                'theme' => $themeDescription,
                'content' => $attendance->content ? [
                    'id' => $attendance->content->id,
                    'description' => $attendance->content->description,
                ] : null,
                'registered_at' => $attendance->registered_at,
                'has_attendance' => $attendance->registered_at ? true : false,
                'participation_score' => $participationScore,
            ];
        });

        return response()->json([
            'success' => true,
            'attendances' => $data,
        ]);
    }

    public function sendAccessMail($personId)
    {
        $person = Person::findOrFail($personId);

        if (!$person->email) {
            return response()->json([
                'success' => false,
                'message' => 'La persona no tiene correo electrónico registrado'
            ], 422);
        }

        try {
            \Mail::to($person->email)->queue(new \App\Mail\ThankYouAccessMail($person));

            return response()->json([
                'success' => true,
                'message' => 'Correo de accesos enviado correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar correo: ' . $e->getMessage()
            ], 500);
        }
    }

    public function sendPasswordRecoveryMail($personId)
    {
        $person = Person::findOrFail($personId);
        $user = User::where('person_id', $person->id)->first();

        if (!$person->email || !$user) {
            return response()->json([
                'success' => false,
                'message' => 'La persona no tiene correo electrÃ³nico o usuario registrado'
            ], 422);
        }

        try {
            $resetUrl = URL::temporarySignedRoute(
                'aca_students_password_recovery_form',
                now()->addMinutes(60),
                ['personId' => $person->id]
            );

            \Mail::to($person->email)->queue(new \App\Mail\StudentPasswordRecoveryMail($person, $resetUrl));

            return response()->json([
                'success' => true,
                'message' => 'Correo de recuperaciÃ³n enviado correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar correo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cambia la contraseña de un estudiante directamente desde el panel.
     * Solo roles Administrador/admin. Requiere confirmar la contraseña del usuario actual.
     */
    public function setStudentPassword(Request $request, $personId)
    {
        $currentUser = Auth::user();

        if (! $currentUser->hasAnyRole(['Administrador', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Solo un Administrador puede cambiar la contraseña de un estudiante.',
            ], 403);
        }

        $this->validate(
            $request,
            [
                'password' => 'required|string',
                'password_confirmation' => 'required|same:password',
                'admin_password' => 'required|string',
            ],
            [
                'password.required' => 'La nueva contraseña es obligatoria.',
                'password_confirmation.required' => 'Debes repetir la contraseña.',
                'password_confirmation.same' => 'Las contraseñas no coinciden.',
                'admin_password.required' => 'Debes ingresar tu contraseña para validar la acción.',
            ]
        );

        if (! Hash::check($request->get('admin_password'), $currentUser->password)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual ingresada no es correcta.',
            ], 422);
        }

        $studentUser = User::where('person_id', $personId)->first();

        if (! $studentUser) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no tiene un usuario registrado.',
            ], 422);
        }

        $studentUser->update([
            'password' => Hash::make($request->get('password')),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Contraseña del estudiante actualizada correctamente.',
        ]);
    }

    public function passwordRecoveryForm(Request $request, $personId)
    {
        return Inertia::render('Academic::Students/PasswordRecovery', [
            'personId' => (int) $personId,
            'resetUrl' => URL::temporarySignedRoute(
                'aca_students_password_recovery_update',
                now()->addMinutes(60),
                ['personId' => $personId]
            ),
        ]);
    }

    public function updateRecoveredPassword(Request $request, $personId)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'number' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $person = Person::where('id', $personId)
            ->where('email', trim($request->get('email')))
            ->where('number', trim($request->get('number')))
            ->first();

        if (!$person) {
            return back()->withErrors([
                'email' => 'Los datos ingresados no coinciden con el alumno.',
                'number' => 'Verifica el email y el nÃºmero de identificaciÃ³n.',
            ]);
        }

        $user = User::where('person_id', $person->id)
            ->where('email', $person->email)
            ->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'No se encontrÃ³ un usuario asociado a estos datos.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->get('password')),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('login')->with('status', 'ContraseÃ±a actualizada correctamente. Ahora puedes iniciar sesiÃ³n.');
    }
}
