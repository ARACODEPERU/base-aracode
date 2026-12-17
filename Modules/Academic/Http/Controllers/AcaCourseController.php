<?php

namespace Modules\Academic\Http\Controllers;

use App\Models\Parameter;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaBrochure;
use Modules\Academic\Entities\AcaCapRegistration;
use Modules\Academic\Entities\AcaCategoryCourse;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Entities\AcaExam;
use Modules\Academic\Entities\AcaInstitution;
use Modules\Academic\Entities\AcaModality;
use Modules\Academic\Entities\AcaStudentAttendance;
use Modules\Academic\Entities\AcaStudentParticipation;
use Modules\Academic\Entities\AcaTeacher;
use Modules\Academic\Entities\AcaTeacherCourse;
use Modules\Academic\Support\CourseSchedule;
use Modules\Security\Entities\SecurityBaseText;
use Modules\Security\Entities\SecurityBaseTextCourse;

class AcaCourseController extends Controller
{
    use ValidatesRequests;

    /**
     * Display a listing of the resource.
     *
     * @return Renderable
     */
    protected $P000010; // /token Tiny

    protected $P000018;

    protected $RPTABLE;

    public function __construct()
    {
        $this->RPTABLE = env('RECORDS_PAGE_TABLE') ?? 10;
        $this->P000010 = Parameter::where('parameter_code', 'P000010')->value('value_default');
        $this->P000018 = Parameter::where('parameter_code', 'P000018')->value('value_default');
    }

    /**
     * El formulario de cursos oculta los campos de certificado (titulo,
     * descripcion y descuento) cuando el parametro P000018 no esta activo
     * (ver Courses/Partials/CreateForm.vue), asi que el servidor no puede
     * exigirlos siempre: era la causa de que guardar un curso devolviera 302 en
     * silencio, porque el unico mensaje de error se pintaba dentro del bloque
     * oculto.
     */
    private function certificateDataEnabled(): bool
    {
        return filter_var($this->P000018, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * aca_courses.certificate_title es NOT NULL: cuando el campo viene vacio (o no
     * se envia) se guarda el nombre del curso, que es lo que ya usa el render de
     * certificados como respaldo ($course->certificate_title ?? $course->description).
     */
    private function certificateTitleFrom(Request $request, ?string $fallback = null): string
    {
        $title = trim((string) $request->get('certificate_title'));

        if ($title !== '') {
            return $title;
        }

        return trim((string) ($fallback ?: $request->get('description')));
    }

    public function index()
    {
        // dd(request()->all('status'));
        $courses = (new AcaCourse)->newQuery();
        if (request()->has('search')) {
            $courses->where('description', 'like', '%'.request()->input('search').'%');
        }
        if (request()->has('modality')) {
            $courses->where('modality_id', '=', request()->input('modality'));
        }
        if (request()->has('status')) {

            if (request()->get('status') == 1) {
                $courses->where('status', true);
            }

            if (request()->get('status') == 0) {
                $courses->where('status', false);
            }
        }
        $courses->orderBy('id', 'DESC');
        $courses->with([
            'category',
            'modality',
            'exam' => function ($query) {
                $query->whereNull('module_id');
            },
        ]);
        $courses = $courses->paginate($this->RPTABLE)->onEachSide(2);

        $categories = AcaCategoryCourse::get();
        $modalities = AcaModality::get();
        $types = getEnumValues('aca_courses', 'type_description');

        $institutions = AcaInstitution::where('status', true)->get();

        return Inertia::render('Academic::Courses/List', [
            'courses' => $courses,
            'institutions' => $institutions,
            'categories' => $categories,
            'modalities' => $modalities,
            'types' => $types,
            'coursesActive' => AcaCourse::where('status', true)->count(),
            'canPreview' => (bool) Auth::user()?->hasAnyRole(['admin', 'Administrador']),
            'filters' => request()->all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Renderable
     */
    public function create()
    {
        $categories = AcaCategoryCourse::all();
        $modalities = AcaModality::all();
        $types = getEnumValues('aca_courses', 'type_description');
        $sectors = getEnumValues('aca_courses', 'sector_description');

        return Inertia::render('Academic::Courses/Create', [
            'modalities' => $modalities,
            'categories' => $categories,
            'types' => $types,
            'sectors' => $sectors,
            'P000018' => $this->P000018,
            // Visibilidad de los textos base: en el alta todo arranca visible.
            'base_text_settings' => SecurityBaseText::courseSettings(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Renderable
     */
    public function store(Request $request)
    {
        $this->validate(
            $request,
            [
                'description' => 'required',
                'course_date' => 'required',
                // Datos de calendario que usa la ficha de negociacion: son opcionales.
                'course_end_date' => 'nullable|date|after_or_equal:course_date',
                'sessions_count' => 'nullable|integer|min:0|max:32767',
                // Curso asincrono: clases grabadas en lugar de sesiones en vivo.
                'is_async' => 'nullable|boolean',
                'category_id' => 'required',
                'image' => 'required',
                'modality_id' => 'required',
                'type_description' => 'required',
                'certificate_title' => $this->certificateDataEnabled() ? 'required' : 'nullable',
                // Visibilidad de los textos base que el curso eligio (los checks
                // no pueden bloquear el guardado del curso).
                'base_texts' => 'nullable|array',
            ]
        );

        $timestamp = strtotime($request->get('course_date'));

        // Un curso asincrono no tiene fecha de fin: el campo se oculta en el
        // formulario y se guarda siempre nulo.
        $isAsync = $request->boolean('is_async');

        $courseNew = AcaCourse::create([
            'status' => $request->get('status') ? true : false,
            'description' => $request->get('description'),
            'usine' => $request->get('usine'),
            'course_day' => date('d', $timestamp),
            'course_month' => date('m', $timestamp),
            'course_year' => date('Y', $timestamp),
            'course_end_date' => ! $isAsync && $request->filled('course_end_date') ? $request->get('course_end_date') : null,
            'sessions_count' => $request->filled('sessions_count') ? (int) $request->get('sessions_count') : null,
            'is_async' => $isAsync,
            'category_id' => $request->get('category_id'),
            'modality_id' => $request->get('modality_id'),
            'type_description' => $request->get('type_description'),
            'sector_description' => $request->get('sector_description'),
            'price' => $request->get('price') ?? 0,
            'certificate_description' => $request->filled('certificate_description') ? trim($request->get('certificate_description')) : null,
            'certificate_title' => $this->certificateTitleFrom($request),
            'discount' => $request->get('discount') ?? 0,
            'discount_applies' => $request->get('discount_applies') ?? null,
            'auto_certificate' => $request->get('auto_certificate') ? true : false,
            'round_grades' => $request->boolean('round_grades'),
        ]);

        $path = null;

        $destination = 'uploads/courses';
        $base64Image = $request->get('image');

        if ($base64Image) {
            $fileData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64Image));
            if (PHP_OS == 'WINNT') {
                $tempFile = tempnam(sys_get_temp_dir(), 'img');
            } else {
                $tempFile = tempnam('/var/www/html/img_temp', 'img');
            }
            file_put_contents($tempFile, $fileData);
            $mime = mime_content_type($tempFile);

            $name = uniqid('', true).'.'.str_replace('image/', '', $mime);
            $file = new UploadedFile(realpath($tempFile), $name, $mime, null, true);

            if ($file) {
                // $original_name = strtolower(trim($file->getClientOriginalName()));
                // $file_name = time() . rand(100, 999) . $original_name;
                $original_name = strtolower(trim($file->getClientOriginalName()));
                $original_name = str_replace(' ', '_', $original_name);
                $extension = $file->getClientOriginalExtension();
                $file_name = time().rand(100, 999).'.'.$extension;
                $path = Storage::disk('public')->putFileAs($destination, $file, $file_name);
                $courseNew->image = $path;
                $courseNew->save();
            }
        }

        // Visibilidad de los textos base en este curso: solo se guardan las
        // claves que Textos base permite configurar.
        SecurityBaseTextCourse::syncFromRequest($courseNew->id, (array) $request->input('base_texts', []));

        return redirect()->route('aca_courses_information', $courseNew->id)
            ->with('message', 'Curso creado con éxito, registrar informacion del curso');
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function information($id)
    {
        $course_teachers = AcaTeacherCourse::with('teacher.person')->where('course_id', $id)->get();

        $teachers = AcaTeacher::with('person')->get();

        if (count($teachers) > 0) {
            $teachers = $teachers->toArray();
        }
        if (count($course_teachers) > 0) {
            $course_teachers = $course_teachers->toArray();
        }

        return Inertia::render('Academic::Courses/Information', [
            'brochure' => AcaBrochure::where('course_id', $id)->first(),
            'course' => AcaCourse::find($id),
            'tiny_api_key' => $this->P000010,
            'teachers' => $teachers,
            'course_teachers' => $course_teachers,
        ]);
    }

    public function edit($id)
    {
        $categories = AcaCategoryCourse::all();
        $modalities = AcaModality::all();
        $types = getEnumValues('aca_courses', 'type_description');
        $sectors = getEnumValues('aca_courses', 'sector_description');

        return Inertia::render('Academic::Courses/Edit', [
            'course' => AcaCourse::find($id),
            'modalities' => $modalities,
            'categories' => $categories,
            'types' => $types,
            'sectors' => $sectors,
            'P000018' => $this->P000018,
            // Visibilidad de los textos base guardada para este curso.
            'base_text_settings' => SecurityBaseText::courseSettings((int) $id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function update(Request $request)
    {
        $id = $request->get('id');

        $this->validate(
            $request,
            [
                'description' => 'required',
                'course_date' => 'required',
                // Datos de calendario que usa la ficha de negociacion: son opcionales.
                'course_end_date' => 'nullable|date|after_or_equal:course_date',
                'sessions_count' => 'nullable|integer|min:0|max:32767',
                // Curso asincrono: clases grabadas en lugar de sesiones en vivo.
                'is_async' => 'nullable|boolean',
                'category_id' => 'required',
                'modality_id' => 'required',
                'type_description' => 'required',
                'certificate_title' => $this->certificateDataEnabled() ? 'required' : 'nullable',
                // Visibilidad de los textos base que el curso eligio (los checks
                // no pueden bloquear el guardado del curso).
                'base_texts' => 'nullable|array',
            ]
        );

        $course = AcaCourse::find($id);
        $timestamp = strtotime($request->get('course_date'));
        $isAsync = $request->boolean('is_async');

        // dd($request->get('category_id'));
        $course->status = $request->get('status') ? true : false;
        $course->description = $request->get('description');
        $course->usine = $request->get('usine');
        $course->course_day = date('d', $timestamp);
        $course->course_month = date('m', $timestamp);
        $course->course_year = date('Y', $timestamp);
        // Un curso asincrono no tiene fecha de fin: el campo se oculta en el formulario.
        $course->course_end_date = ! $isAsync && $request->filled('course_end_date') ? $request->get('course_end_date') : null;
        $course->sessions_count = $request->filled('sessions_count') ? (int) $request->get('sessions_count') : null;
        $course->is_async = $isAsync;
        $course->category_id = $request->get('category_id');
        $course->modality_id = $request->get('modality_id');
        $course->type_description = $request->get('type_description');
        $course->sector_description = $request->get('sector_description');
        $course->price = $request->get('price') ?? 0;
        $course->certificate_description = $request->filled('certificate_description') ? trim($request->get('certificate_description')) : null;
        $course->certificate_title = $this->certificateTitleFrom($request, $course->certificate_title);
        $course->discount = $request->get('discount') ?? 0;
        $course->discount_applies = $request->get('discount_applies') ?? null;
        $course->auto_certificate = $request->get('auto_certificate') ? true : false;
        $course->round_grades = $request->boolean('round_grades');

        $destination = 'uploads/courses';
        $base64Image = $request->get('image');

        if ($base64Image) {
            $fileData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64Image));
            if (PHP_OS == 'WINNT') {
                $tempFile = tempnam(sys_get_temp_dir(), 'img');
            } else {
                $tempFile = tempnam('/var/www/html/img_temp', 'img');
            }
            file_put_contents($tempFile, $fileData);
            $mime = mime_content_type($tempFile);

            $name = uniqid('', true).'.'.str_replace('image/', '', $mime);
            $file = new UploadedFile(realpath($tempFile), $name, $mime, null, true);

            if ($file) {
                // $original_name = strtolower(trim($file->getClientOriginalName()));
                // $file_name = time() . rand(100, 999) . $original_name;
                $original_name = strtolower(trim($file->getClientOriginalName()));
                $original_name = str_replace(' ', '_', $original_name);
                $extension = $file->getClientOriginalExtension();
                $file_name = time().rand(100, 999).'.'.$extension;
                $path = Storage::disk('public')->putFileAs($destination, $file, $file_name);
                $course->image = $path;
            }
        }

        $course->save();

        // Al guardar el curso, su landing existente queda con las mismas fechas.
        CourseSchedule::syncLandingFromCourse($course);

        // Visibilidad de los textos base en este curso: solo se guardan las
        // claves que Textos base permite configurar.
        SecurityBaseTextCourse::syncFromRequest($course->id, (array) $request->input('base_texts', []));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $message = null;
        $success = false;
        try {
            // Usamos una transacción para asegurarnos de que la operación se realice de manera segura.
           // 1. Buscamos el curso. findOrFail lanzará una excepción si no existe,
            // lo cual detendrá el flujo y saltará al catch.
            $item = AcaCourse::findOrFail($id);

            // 2. Eliminamos el curso.
            $item->delete();

            // 3. Buscamos el OnliItem. Usamos un condicional por seguridad
            // para evitar un error de "delete() on null" si el registro no existe.
            $onliItem = OnliItem::where('item_id', $id)->first();

            if ($onliItem) {
                $onliItem->delete();
            }

            // 4. Si todo salió bien, confirmamos los cambios.
            DB::commit();

            $message = 'Curso eliminado correctamente';
            $success = true;
        } catch (\Exception $e) {
            // Si ocurre alguna excepción durante la transacción, hacemos rollback para deshacer cualquier cambio.
            DB::rollback();
            $success = false;
            $message = $e->getMessage();
        }

        return response()->json([
            'success' => $success,
            'message' => $message,
        ]);
    }

    public function getCoursesTeacherNull()
    {
        $courses = [];
        if (Auth::user()->hasAnyRole(['admin', 'Docente', 'Administrador'])) {
            $courses = AcaCourse::whereNull('teacher_id')->get();
        }

        return response()->json([
            'courses' => $courses,
        ]);
    }

    public function enrolledStudents($id)
    {
        $course = AcaCourse::find($id);
        $search = request()->input('search');

        $students = AcaCapRegistration::with(['student.person', 'document'])
            ->where('course_id', $id)
            // Aplicamos el filtro solo si existe búsqueda
            ->when($search, function ($query) use ($search) {
                $query->whereHas('student.person', function ($q) use ($search) {
                    $q->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('number', '=', $search);
                });
            })
            ->paginate(20)
            ->through(function ($registration) {
                $registration->checkbox = false;
                // Corregido: Si tiene document_id O sale_note_id se considera enviado (ajusta según tu lógica si es AND u OR)
                $registration->email_send = $registration->document_id || $registration->sale_note_id ? true : false;

                return $registration;
            });

        return Inertia::render('Academic::Courses/EnrolledStudents', [
            'course' => $course,
            'students' => $students,
            'filters' => request()->all(),
        ]);
    }

    /**
     * Crear o actualizar examen final del curso
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateOrCreateCourseExam(Request $request)
    {
        // 1. Validación de los campos recibidos
        $this->validate($request, [
            'course_id' => 'required',
            'description' => 'required|string|max:255',
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
            'duration_minutes' => 'required|numeric|min:1',
            'attempts' => 'required|numeric|min:0',
            'status' => 'required',
            'answer_key_pdf' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // 2. Preparar los datos básicos para la persistencia
        $data = [
            'course_id' => $request->get('course_id'),
            'description' => $request->get('description'),
            'date_start' => $request->get('date_start'),
            'date_end' => $request->get('date_end'),
            'duration_minutes' => (int) $request->get('duration_minutes'),
            'attempts' => (int) $request->get('attempts'),
            'status' => $request->get('status'),
        ];

        // 3. Lógica de subida de archivo personalizada
        if ($request->hasFile('answer_key_pdf')) {
            $file = $request->file('answer_key_pdf');

            // Procesar nombre original
            $original_name = strtolower(trim($file->getClientOriginalName()));
            $original_name = str_replace(' ', '_', $original_name);

            $extension = $file->getClientOriginalExtension();
            $file_name = time().rand(100, 999).'.'.$extension;

            $destination = 'uploads/courses/exams';

            // Guardar el archivo con el nombre generado
            $path = Storage::disk('public')->putFileAs($destination, $file, $file_name);

            // Asignar a los campos correspondientes
            $data['file_resolved_name'] = $original_name;
            $data['file_resolved_path'] = $path;
        }

        // 4. Update or Create basado solo en course_id (para examen de curso)
        AcaExam::updateOrCreate(
            [
                'id' => $request->id,
            ],
            $data
        );

    }

    /**
     * Vista de participaciones de estudiantes
     *
     * @param  int  $courseId  ID del curso
     * @return \Inertia\Response
     */
    public function participations()
    {
        $courses = AcaCourse::with([
            'modules.themes.contents' => function ($query) {
                $query->where('is_file', 3); // Solo videoconferencias (Zoom)
            },
        ])->get();

        return Inertia::render('Academic::Courses/StudentParticipations', [
            'courses' => $courses,
        ]);
    }

    /**
     * Buscar estudiantes con filtros para participaciones
     *
     * @param  int  $courseId  ID del curso
     * @return \Illuminate\Http\JsonResponse
     */
    public function searchParticipations(Request $request, $courseId)
    {
        $request->validate([
            'module_id' => 'nullable|exists:aca_modules,id',
            'theme_id' => 'nullable|exists:aca_themes,id',
            'content_id' => 'nullable|exists:aca_contents,id',
        ]);

        // Obtener estudiantes del curso
        $registrations = AcaCapRegistration::with(['student.person'])
            ->where('course_id', $courseId)
            ->where('status', true)
            ->get();

        // Obtener participaciones existentes según filtros
        $participationsQuery = AcaStudentParticipation::where('course_id', $courseId);

        if ($request->module_id) {
            $participationsQuery->where('module_id', $request->module_id);
        }

        if ($request->theme_id) {
            $participationsQuery->where('theme_id', $request->theme_id);
        }

        if ($request->content_id) {
            $participationsQuery->where('content_id', $request->content_id);
        }

        $participations = $participationsQuery->get();
        $participationsByStudent = $participations->keyBy('student_id');

        // Obtener ASISTENCIAS en UNA SOLA CONSULTA (elimina N+1)
        $attendanceQuery = AcaStudentAttendance::where('course_id', $courseId)
            ->whereIn('student_id', $registrations->pluck('student.id'));

        if ($request->module_id) {
            $attendanceQuery->where('module_id', $request->module_id);
        }

        if ($request->content_id) {
            $attendanceQuery->where('content_id', $request->content_id);
        }

        $attendanceStudentIds = $attendanceQuery->pluck('student_id')->toArray();

        // Combinar estudiantes con sus participaciones
        $students = $registrations->map(function ($reg) use ($participationsByStudent, $attendanceStudentIds) {
            $participation = $participationsByStudent->get($reg->student->id);

            // Si no existe participación, verificar asistencia
            $participationScore = null;
            $hasAttendance = false;
            if (! $participation) {
                // Verificar si el estudiante tiene asistencia (usando el array precargado)
                $hasAttendance = in_array($reg->student->id, $attendanceStudentIds);

                if ($hasAttendance) {
                    $participationScore = 12; // Nota por haber asistido
                }
            }

            return [
                'id' => $reg->student->id,
                'name' => $reg->student->person ? $reg->student->person->full_name : 'Sin nombre',
                'number' => $reg->student->person ? $reg->student->person->number : 'Sin número',
                'email' => $reg->student->person ? $reg->student->person->email : '',
                'participation' => $participation ? [
                    'id' => $participation->id,
                    'participation_score' => $participation->participation_score,
                    'teacher_comment' => $participation->teacher_comment,
                ] : ($hasAttendance ? [
                    'id' => null,
                    'participation_score' => $participationScore,
                    'teacher_comment' => '',
                ] : null),
            ];
        });

        return response()->json([
            'success' => true,
            'students' => $students,
        ]);
    }

    /**
     * Guardar o actualizar participación de estudiante
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeParticipation(Request $request)
    {
        // 1. Validación de datos
        $request->validate([
            'student_id' => 'required|exists:aca_students,id',
            'course_id' => 'nullable|exists:aca_courses,id',
            'module_id' => 'nullable|exists:aca_modules,id',
            'theme_id' => 'nullable|exists:aca_themes,id',
            'content_id' => 'required|exists:aca_contents,id',
            'participation_score' => 'nullable|numeric|min:0|max:20',
            'teacher_comment' => 'nullable|string',
        ]);

        $userId = Auth::user()->id;

        // 2. Primero buscamos si ya existe para armar el historial de cambios
        $existingParticipation = AcaStudentParticipation::where('student_id', $request->student_id)
            ->where('course_id', $request->course_id)
            ->where('module_id', $request->module_id)
            ->where('theme_id', $request->theme_id)
            ->where('content_id', $request->content_id)
            ->first();

        // 3. Preparamos el array de historial solo si ya existía el registro
        $history = null;
        if ($existingParticipation) {
            $history = $existingParticipation->edited_by ?? [];
            $history[] = [
                'user_id' => $userId,
                'updated_at' => now()->toISOString(),
            ];
        }

        // 4. El "Upsert" mágico de Laravel
        $participation = AcaStudentParticipation::updateOrCreate(
            // Condición para buscar el registro (Claves únicas de negocio)
            [
                'student_id' => $request->student_id,
                'course_id' => $request->course_id,
                'module_id' => $request->module_id,
                'theme_id' => $request->theme_id,
                'content_id' => $request->content_id,
            ],
            // Valores que se van a insertar o actualizar
            [
                'participation_score' => $request->participation_score,
                'teacher_comment' => $request->teacher_comment,
                // Si es nuevo, se usa "created_by". Si ya existe, se mantiene el que estaba.
                'created_by' => $existingParticipation ? $existingParticipation->created_by : $userId,
                // Si es nuevo queda en null, si es edición se guarda el historial que armamos arriba
                'edited_by' => $history,
            ]
        );

        // 5. Respuesta única (Laravel sabrá si fue "creado" o "actualizado")
        $wasRecentlyCreated = $participation->wasRecentlyCreated;

        return response()->json([
            'success' => true,
            'message' => $wasRecentlyCreated ? 'Participación guardada correctamente' : 'Participación actualizada correctamente',
            'participation' => $participation,
        ]);
    }

    /**
     * Guardar todas las participaciones de estudiantes en una sola acción
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeAllParticipations(Request $request)
    {
        $request->validate([
            'participations' => 'required|array',
            'participations.*.student_id' => 'required|exists:aca_students,id',
            'participations.*.course_id' => 'nullable|exists:aca_courses,id',
            'participations.*.module_id' => 'nullable|exists:aca_modules,id',
            'participations.*.theme_id' => 'nullable|exists:aca_themes,id',
            'participations.*.content_id' => 'required|exists:aca_contents,id',
            'participations.*.participation_score' => 'nullable|numeric|min:0|max:20',
            'participations.*.teacher_comment' => 'nullable|string',
        ]);

        $userId = Auth::user()->id;
        $savedCount = 0;

        $participations = $request->participations;
        if (empty($participations)) {
            return response()->json(['success' => true, 'message' => 'No hay participaciones para guardar']);
        }

        $first = $participations[0];

        $existingParticipations = AcaStudentParticipation::where('course_id', $first['course_id'])
            ->where('module_id', $first['module_id'])
            ->where('theme_id', $first['theme_id'])
            ->where('content_id', $first['content_id'])
            ->get()
            ->keyBy('student_id');

        foreach ($participations as $participationData) {
            $studentId = $participationData['student_id'];
            $existing = $existingParticipations->get($studentId);

            if ($existing) {
                $existing->participation_score = $participationData['participation_score'];
                $existing->teacher_comment = $participationData['teacher_comment'];

                $history = $existing->edited_by ?? [];
                $history[] = [
                    'user_id' => $userId,
                    'updated_at' => now()->toISOString(),
                ];
                $existing->edited_by = $history;
                $existing->save();
            } else {
                AcaStudentParticipation::create([
                    'student_id' => $studentId,
                    'course_id' => $participationData['course_id'],
                    'module_id' => $participationData['module_id'],
                    'theme_id' => $participationData['theme_id'],
                    'content_id' => $participationData['content_id'],
                    'participation_score' => $participationData['participation_score'],
                    'teacher_comment' => $participationData['teacher_comment'],
                    'created_by' => $userId,
                    'edited_by' => null,
                ]);
            }
            $savedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "Se guardaron {$savedCount} participaciones correctamente",
        ]);
    }
}
