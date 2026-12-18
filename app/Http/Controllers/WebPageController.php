<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Sale;
use App\Models\SaleProduct;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\CMS\Entities\CmsSection;
use Modules\Onlineshop\Entities\OnliItem;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Entities\AcaCategoryCourse;
use Modules\Onlineshop\Entities\OnliSale;
use Modules\Onlineshop\Entities\OnliSaleDetail;
use Modules\Onlineshop\Entities\OnliCarritoAbandonado;
use Modules\Commercial\Support\LegalAcceptance;
use Modules\Commercial\Support\LegalChecks;
use Modules\Treasury\Services\TreasuryHooks;
use Modules\Academic\Entities\AcaTeacher;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Payment\PaymentClient;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Mail\StudentRegistrationMailable;
use Illuminate\Support\Facades\Mail;
use App\Mail\ConfirmPurchaseMail;
use App\Models\Country;
use App\Models\Department;
use App\Models\District;
use Carbon\Carbon;
use Modules\Academic\Entities\AcaStudent;
use Modules\Academic\Entities\AcaCapRegistration;
use Modules\Academic\Entities\AcaCourseLanding;
use Modules\Academic\Entities\AcaStudentCoursesInterest;
use Modules\CMS\Entities\CmsLanding;
use Modules\Socialevents\Entities\EvenEvent;
use App\Models\Parameter;
use App\Support\PaginaPrincipal;
use App\Support\PersonUserPersistenceVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;


class WebPageController extends Controller
{
    /**
     * Campo trampa del formulario de contacto: viaja oculto en el modal de
     * asesoría y en la página de /contacto, así que ninguna persona lo rellena.
     * Solo lo completan los bots que rellenan todo lo que encuentran.
     */
    private const CAMPO_TRAMPA = 'website';

    private const MENSAJE_EXITO = '¡Mensaje enviado correctamente! Nos pondremos en contacto contigo pronto.';

    protected $listcard;

    public function __construct()
    {

        $this->listcard = CmsSection::where('component_id', 'cursos_area_5')
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();
    }

    public function index(Request $request)
    {
        // Portada publicada en la raíz del dominio: la elige el parámetro
        // PW00001 desde Parámetros y el catálogo de portadas disponibles vive en
        // config/pagina_principal.php (ver App\Support\PaginaPrincipal).
        $portada = PaginaPrincipal::seleccionada();
        //dd($portada);
        // La portada de torneos es la única que necesita datos de la base de
        // datos; las demás se renderizan solas.
        if ($portada === PaginaPrincipal::TORNEOS) {
            $eventos = EvenEvent::whereHas('editions', function ($q) {
                $q->where('landing_published', true);
            })->with(['editions' => function ($q) {
                $q->where('landing_published', true)->orderBy('start_date', 'desc');
            }])->withCount(['editions as editions_count' => function ($q) {
                $q->where('landing_published', true);
            }])->get();

            $eventos->each(function ($evento) {
                $evento->editions->loadCount('equipos');
            });

            return view(PaginaPrincipal::vista($portada), compact('eventos'));
        }

        return view(PaginaPrincipal::vista($portada));
    }

    public function academy()
    {
        return view('aracode.pages.academy');
    }

    public function landing($slug)
    {
        $courses = OnliItem::whereHas('course')->with('course')->latest()->get();
        //$courses = $courses->shuffle();
        $categories = AcaCategoryCourse::all();
        $types = getEnumValues('onli_items', 'additional', 0, 1);

        //$landingPage = CmsLanding::where('slug', $slug)->first();
        $landingPage = CmsLanding::where('menu_id', '01')->first();


        $ids = $landingPage->data_related['items'] ?? [];

        $coursesFree = AcaCourse::whereIn('id', $ids)->get();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        $countries = Country::orderBy('description')->get();
        $documentTypes = DB::table('identity_document_type')->get();
        //$ubigeo = District::with('province.department')->get();
        $ubigeo = Department::get();
        //dd($ubigeo);

        $p = 12; //numero de cursos mostrados PAGINACION

        return view('aracode.pages.landing', [
            'courses' => $courses,
            'categories' => $categories,
            'title' => $title,
            'types' => $types,
            'p' => $p,
            'landingPage' => $landingPage,
            'coursesFree' => $coursesFree,
            'countries' => $countries,
            'documentTypes' => $documentTypes,
            'ubigeo' => $ubigeo
        ]);
    }

    public function nosotros()
    {

        $banner = CmsSection::where('component_id', 'nosotros_banner_area_11')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();


        $visions = CmsSection::where('component_id', 'nosotros_vision_area_12')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        $lider = CmsSection::where('component_id', 'nosotros_lider_area_13')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.nosotros', [
            'banner' => $banner,
            'visions' => $visions,
            'lider' => $lider
        ]);
    }

    public function about()
    {
        return view('aracode.pages.about');
    }

    public function contact()
    {
        return view('aracode.pages.contact');
    }

    public function teachers()
    {
        return view('aracode.pages.teachers');
    }

    public function bookamauta()
    {
        return view('aracode.pages.book-description');
    }

    public function subscriptions()
    {
        return view('aracode.pages.subscriptions');
    }

    public function privacypolicies()
    {
        return view('aracode.pages.privacy-policies');
    }

    public function politicas_devoluciones()
    {
        return view('aracode.pages.politicas_devoluciones');
    }

    public function terms()
    {
        return view('aracode.pages.terms');
    }

    public function storeonline()
    {
        return view('aracode.pages.store-online');
    }

    public function cms()
    {
        return view('aracode.pages.cms');
    }
    public function lms()
    {
        return view('aracode.pages.lms');
    }


    public function billing()
    {
        return view('aracode.pages.billing');
    }


    public function courses()
    {
        $courses = OnliItem::whereHas('course') // Filtra para que solo traiga items con curso existente
                    ->with('course')                  // Carga la relación para evitar el problema de N+1
                    ->latest()
                    ->get();

        //$courses = $courses->shuffle();
        //$categories = AcaCategoryCourse::all();
        $types = getEnumValues('onli_items', 'additional', 0, 1);

        // $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
        //     ->join('cms_section_items', 'section_id', 'cms_sections.id')
        //     ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
        //     ->select(
        //         'cms_items.content',
        //         'cms_section_items.position'
        //     )
        //     ->orderBy('cms_section_items.position')
        //     ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        $p = 12; //numero de cursos mostrados PAGINACION

        return view('aracode.pages.courses', [
            'courses' => $courses,
            //'categories' => $categories,
            // 'banner' => $banner,
            'title' => $title,
            'types' => $types,
            'p' => $p,
        ]);
    }

    public function coursedescription($id)
    {
        if(is_numeric($id) && $id >0){
            $item = OnliItem::find($id);

            $course = AcaCourse::with('category')
                ->with('modality')
                ->with('modules')
                ->with('teachers.teacher.person.resumes')
                ->with('brochure')
                ->with('agreements')
                ->where('id', $item->item_id)
                ->first();

            $latest_courses = OnliItem::with('course')
                ->orderBy('id', 'desc')
                ->where('id', '!=', $id)
                ->take(10)
                ->get()
                ->shuffle()
                ->take(3);


            return view('aracode.pages.course-description', [
                'course' => $course,
                'item' => $item,
                'latest_courses' => $latest_courses
            ]);
        }else{
            return redirect()->route('course_url_slug', $id);
        }

    }

    public function course_url_slug($slug)
    {
        // Ruta amigable de la landing publica: /curso/{slug}.
        $landing = AcaCourseLanding::with('course')
            ->with('course.category')
            ->with('course.modality')
            ->with('course.brochure')
            ->where('url_slug', $slug)
            ->where('is_published', true)
            ->first();

        // Si la landing no esta publicada, ofrecer la descripcion del curso en
        // lugar de fallar: los enlaces al slug siempre deben llevar a algo util.
        if (! $landing) {
            $fallbackCourse = AcaCourse::where('slug', $slug)->first();

            if ($fallbackCourse && filled($fallbackCourse->slug)) {
                return redirect()->route('web_curso_descripcion', $fallbackCourse->slug);
            }

            abort(404);
        }

        $teachersPremium = [];

        if ($landing && $landing->staff_section) {
            $staffData = is_array($landing->staff_section)
                ? $landing->staff_section
                : json_decode($landing->staff_section, true);

            if (is_array($staffData) && isset($staffData['teachers']) && is_array($staffData['teachers'])) {
                $teacherIds = array_column($staffData['teachers'], 'teacher_id');

                $teachers = AcaTeacher::whereIn('id', $teacherIds)
                    ->with('person', 'resumes')
                    ->get();

                    foreach ($teacherIds as $index => $teacherId) {
                        $teacher = $teachers->firstWhere('id', $teacherId);
                        if ($teacher && $teacher->person) {
                            $person = $teacher->person;
                            $resumes = $teacher->resumes;
                            $imageUrl = $person->image
                                ? asset('storage/' . $person->image)
                                : 'https://ui-avatars.com/api/?name=' . urlencode($person->formatted_name) . '&rounded=true&size=200';

                               //dd($landing->staff_section['teachers'][0]['teacher_ocupation']);
                            $teachersPremium[] = [
                                'name' => $landing->staff_section['teachers'][$index]['teacher_names'] ?? $person->formatted_name,
                                'role' => $landing->staff_section['teachers'][$index]['teacher_ocupation'] ?? $person->ocupacion,
                                'img' => $imageUrl,
                                'resumes' => $resumes,
                            ];
                        }
                    }
            }
        }

        $colors = [
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
        ];


        // Obtener OnliItem asociado al curso
        $onliItem = null;
        if ($landing && $landing->course) {
            $onliItem = OnliItem::where('item_id', $landing->course->id)->first();
        }

         // Testimonios aprobados y visibles de ESTE curso (se publican al final de la landing).
         $courseTestimonials = $this->publicCourseTestimonials($landing?->course);

         // Schema markup del curso, con su valoracion agregada y resenas cuando las tiene.
         $courseSchema = $this->publicCourseSchema($landing, $courseTestimonials);

         // TODO: la landing publica por slug espera la vista `pages.course-landing`,
         // es decir resources/views/pages/course-landing.blade.php. Esa vista aun
         // no existe en este proyecto (se creara despues); hasta entonces
         // /curso/{slug} no puede renderizar la landing.
         return view ('pages.course-landing', [
             'landing' => $landing,
             'teachers_premium' => $teachersPremium,
             'colors' => $colors,
             'onli_item_id' => $onliItem ? $onliItem->id : null,
             'course_testimonials' => $courseTestimonials,
             'course_schema' => $courseSchema,
        ]);

    }

    public function course_landing_preview($id){
        $landing = AcaCourseLanding::with('course')
            ->with('course.category')
            ->with('course.modality')
            ->with('course.brochure')
            ->where('id', $id)->first();

        $teachersPremium = [];

        if ($landing && $landing->staff_section) {
            $staffData = is_array($landing->staff_section)
                ? $landing->staff_section
                : json_decode($landing->staff_section, true);

            if (is_array($staffData) && isset($staffData['teachers']) && is_array($staffData['teachers'])) {
                $teacherIds = array_column($staffData['teachers'], 'teacher_id');

                $teachers = AcaTeacher::whereIn('id', $teacherIds)
                    ->with('person', 'resumes')
                    ->get();

                foreach ($teacherIds as $index => $teacherId) {
                    $teacher = $teachers->firstWhere('id', $teacherId);
                    if ($teacher && $teacher->person) {
                        $person = $teacher->person;
                        $resumes = $teacher->resumes;
                        $imageUrl = $person->image
                            ? asset('storage/' . $person->image)
                            : 'https://ui-avatars.com/api/?name=' . urlencode($person->formatted_name) . '&rounded=true&size=200';

                           //dd($landing->staff_section['teachers'][0]['teacher_ocupation']);
                        $teachersPremium[] = [
                            'name' => $landing->staff_section['teachers'][$index]['teacher_names'] ?? $person->formatted_name,
                            'role' => $landing->staff_section['teachers'][$index]['teacher_ocupation'] ?? $person->ocupacion,
                            'img' => $imageUrl,
                            'resumes' => $resumes,
                        ];
                    }
                }
            }
        }
        $colors = [
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
            '#ff010b', // Rojo Institucional
            '#575555', // Gris Institucional
        ];


        // Obtener OnliItem asociado al curso
        $onliItem = null;
        if ($landing && $landing->course) {
            $onliItem = OnliItem::where('item_id', $landing->course->id)->first();
        }

        // TODO: el preview del panel usa la misma vista `pages.course-landing`;
        // debe existir en resources/views/pages/course-landing.blade.php.
        return view ('pages.course-landing', [
            'landing' => $landing,
            'teachers_premium' => $teachersPremium,
            'colors' => $colors,
            'onli_item_id' => $onliItem ? $onliItem->id : null,
        ]);
    }

    public function cursodescripcion($slug)
    {
        // Ruta amigable: /curso-descripcion/{slug}. El slug es el de aca_courses;
        // se mantiene compatibilidad: si llega un id numerico antiguo redirige 301
        // a su slug amigable para no romper enlaces ya indexados.
        if (is_numeric($slug) && (int) $slug > 0) {
            $legacyItem = OnliItem::find((int) $slug);
            $legacyCourse = $legacyItem ? AcaCourse::find($legacyItem->item_id) : null;

            if ($legacyCourse && filled($legacyCourse->slug)) {
                return redirect()->route('web_curso_descripcion', $legacyCourse->slug, 301);
            }

            abort(404);
        }

        $course = AcaCourse::with('category')
            ->with('modality')
            ->with('modules')
            ->with('teachers.teacher.person.resumes')
            ->with('brochure')
            ->with('agreements')
            ->where('slug', $slug)
            ->firstOrFail();

        $item = OnliItem::where('item_id', $course->id)
            ->where('entitie', 'Modules-Academic-Entities-AcaCourse')
            ->first();

        $latest_courses = OnliItem::with('course')
            ->orderBy('id', 'desc')
            ->where('id', '!=', $item?->id)
            ->take(10)
            ->get()
            ->shuffle()
            ->take(3);

        return view('aracode.pages.course-description', [
            'course' => $course,
            'item' => $item,
            'onli_item_id' => $item?->id,
            'latest_courses' => $latest_courses
        ]);
    }



    public function shopcart()
    {
        // El checkout de la vista necesita el catalogo de tipos de documento.
        // El selector de moneda solo aparece con el modo multi-moneda (PTM0004) activo.
        try {
            $rate = app(\Modules\Sales\Services\ExchangeRateService::class)->getCurrentRate('USD');
            $exchangeRate = $rate ? (float) $rate['rate'] : null;
        } catch (\Throwable $e) {
            $exchangeRate = null;
        }

        return view('aracode.pages.shop-cart', [
            'documentTypes' => DB::table('identity_document_type')->get(),
            // Casillas legales del bloque F: el carrito arranca con la
            // configuracion de Textos base; al cargar sus cursos el script oculta
            // las que ninguno pide (union), siempre bajo Textos base.
            'legal_checks' => LegalChecks::options(),
            'multiCurrencyEnabled' => app(\Modules\Sales\Services\ExchangeRateService::class)->isMultiCurrencyEnabled(),
            'exchangeRate' => $exchangeRate,
        ]);
    }

    public function cartPreference(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|array|min:1',
            'item_id.*' => 'integer|distinct',
            'currency' => ['nullable', 'string', Rule::in(['PEN', 'USD'])],
        ]);

        if (!config('services.mercadopago.token') || !config('services.mercadopago.key')) {
            return response()->json(['error' => 'MercadoPago no esta configurado correctamente.'], 422);
        }

        MercadoPagoConfig::setAccessToken(config('services.mercadopago.token'));

        // Moneda del pago: PEN por defecto; USD requiere PTM0004 activo y TC vigente.
        $currency = strtoupper((string) ($validated['currency'] ?? 'PEN'));
        $exchangeRate = null;

        if ($currency !== 'PEN') {
            $exchangeService = app(\Modules\Sales\Services\ExchangeRateService::class);

            if (! $exchangeService->isMultiCurrencyEnabled()) {
                return response()->json(['error' => 'El sistema está configurado para operar solo en soles (parámetro PTM0004 desactivado).'], 422);
            }

            $rate = $exchangeService->getCurrentRate($currency);

            if (! $rate || (float) $rate['rate'] <= 0) {
                return response()->json(['error' => "No hay tipo de cambio vigente para {$currency}. Intentalo mas tarde."], 422);
            }

            $exchangeRate = (float) $rate['rate'];
        }

        $items = $this->cartItemsFromIds($validated['item_id']);
        $mercadoItems = [];
        $products = [];
        $total = 0;

        foreach ($items as $item) {
            $price = round((float) $item->price, 2);

            // En USD los precios del catalogo (en soles) se convierten con el TC
            // del dia de la compra; ese TC queda guardado en la venta.
            if ($exchangeRate !== null) {
                $price = round($price / $exchangeRate, 2);
            }

            $mercadoItems[] = [
                'id' => $item->id,
                'title' => $item->name,
                'quantity' => 1,
                'currency_id' => $currency,
                'unit_price' => $price
            ];

            $products[] = [
                'id' => $item->id,
                'image' => $item->image,
                'name' => $item->name,
                'item_id' => $item->item_id,
                'price' => $price,
                'quantity' => 1,
                'total' => $price,
                'additional' => $item->additional
            ];

            $total += $price;
        }

        try {
            $preference = (new PreferenceClient())->create([
                'items' => $mercadoItems,
            ]);
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            $response = $e->getApiResponse();
            $content = $response ? $response->getContent() : [];

            return response()->json([
                'error' => 'No se pudo crear la preferencia de MercadoPago: ' . ($content['message'] ?? $e->getMessage())
            ], 412);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'No se pudo crear la preferencia de MercadoPago.'
            ], 500);
        }

        return response()->json([
            'preference' => $preference->id,
            'products' => $products,
            'total' => round($total, 2),
            'public_key' => config('services.mercadopago.key'),
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
        ]);
    }

    public function cartProcessPayment(Request $request)
    {
        // Primero se cargan los cursos del carrito: de ellos salen las casillas
        // legales que la compra exige (union de sus cursos, bajo Textos base).
        $validated = $request->validate([
            'item_id' => 'required|array|min:1',
            'item_id.*' => 'integer|distinct',
            'cardFormData' => 'required|array',
            'currency' => ['nullable', 'string', Rule::in(['PEN', 'USD'])],
        ]);

        $items = $this->cartItemsFromIds($validated['item_id']);
        $courseIds = $this->courseIdsFromItems($items);

        // Las casillas legales del bloque F se validan ANTES de cobrar: si
        // falta una, no se llama a MercadoPago ni se registra la venta.
        $request->validate(LegalChecks::rules($courseIds), LegalChecks::messages($courseIds));

        $cardData = $validated['cardFormData'];

        // Moneda del pago: el JS envia la elegida en el carrito; USD requiere
        // PTM0004 activo. El TC se vuelve a resolver en el SERVIDOR (no se
        // confia en el enviado) y es el que quedara guardado en la venta.
        $currency = strtoupper((string) ($validated['currency'] ?? 'PEN'));
        $exchangeRate = null;

        if ($currency !== 'PEN') {
            $exchangeService = app(\Modules\Sales\Services\ExchangeRateService::class);

            if (! $exchangeService->isMultiCurrencyEnabled()) {
                return response()->json(['error' => 'El sistema está configurado para operar solo en soles (parámetro PTM0004 desactivado).'], 422);
            }

            $rate = $exchangeService->getCurrentRate($currency);

            if (! $rate || (float) $rate['rate'] <= 0) {
                return response()->json(['error' => "No hay tipo de cambio vigente para {$currency}. Intentalo mas tarde."], 422);
            }

            $exchangeRate = (float) $rate['rate'];
        }

        $expectedTotal = $this->cartTotal($items);

        // En USD el total esperado es el catalogo convertido con el TC del dia.
        if ($exchangeRate !== null) {
            $expectedTotal = round($expectedTotal / $exchangeRate, 2);
        }

        $sentTotal = round((float) ($cardData['transaction_amount'] ?? 0), 2);

        if (abs($expectedTotal - $sentTotal) > 0.01) {
            return response()->json([
                'error' => 'El importe enviado no coincide con el precio actual de los productos.'
            ], 422);
        }

        if (!config('services.mercadopago.token')) {
            return response()->json(['error' => 'MercadoPago no esta configurado correctamente.'], 422);
        }

        MercadoPagoConfig::setAccessToken(config('services.mercadopago.token'));
        $payer = $this->normalizeMercadoPagoPayer($cardData['payer'] ?? []);
        if (!$payer) {
            return response()->json(['error' => 'Ingresa un correo valido en el formulario de MercadoPago.'], 422);
        }

        try {
            $payment = (new PaymentClient())->create([
                'token' => $cardData['token'] ?? null,
                'issuer_id' => $cardData['issuer_id'] ?? null,
                'payment_method_id' => $cardData['payment_method_id'] ?? null,
                'transaction_amount' => $expectedTotal,
                'installments' => $cardData['installments'] ?? 1,
                'payer' => $payer,
            ]);
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            $response = $e->getApiResponse();
            $content = $response ? $response->getContent() : [];
            return response()->json([
                'error' => 'Error al procesar el pago: ' . ($content['message'] ?? $e->getMessage())
            ], 412);
        }

        if ($payment->status !== 'approved') {
            return response()->json([
                'status' => $payment->status,
                'message' => $payment->status_detail,
            ], 422);
        }

        $identification = $payer['identification'] ?? [];

        DB::beginTransaction();
        try {
            $sale = OnliSale::create([
                'module_name' => 'Onlineshop',
                'person_id' => null,
                'clie_full_name' => trim(($payer['first_name'] ?? '') . ' ' . ($payer['last_name'] ?? '')),
                'phone' => $payer['phone']['number'] ?? null,
                'email' => $payer['email'] ?? null,
                'total' => $expectedTotal,
                'transaction_amount' => $expectedTotal,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'installments' => $cardData['installments'] ?? 1,
                'identification_type' => $identification['type'] ?? null,
                'identification_number' => $identification['number'] ?? null,
                'token' => $cardData['token'] ?? null,
                'response_status' => $payment->status,
                'response_status_detail' => $payment->status_detail,
                'response_id' => null,
                'response_date_approved' => Carbon::now()->format('Y-m-d'),
                'response_payer' => json_encode($request->all()),
                'response_payment_method_id' => $cardData['payment_method_id'] ?? null,
                // Constancia de las aceptaciones del bloque F: la misma que guarda
                // la ficha de negociación (aceptación, versión y datos del cliente),
                // solo de las casillas que los cursos del carrito exigen.
                'legal_accepted' => LegalAcceptance::record($request, [], $courseIds),
            ]);

            $sale->mercado_payment_id = $payment->id;
            $sale->mercado_payment = json_encode($payment);

            foreach ($items as $item) {
                // El detalle guarda el precio en la moneda del pago (convertido si USD).
                $detailPrice = $exchangeRate !== null ? round((float) $item->price / $exchangeRate, 2) : (float) $item->price;

                OnliSaleDetail::create([
                    'sale_id' => $sale->id,
                    'item_id' => $item->item_id,
                    'entitie' => $item->entitie,
                    'price' => $detailPrice,
                    'quantity' => 1,
                    'onli_item_id' => $item->id,
                ]);
            }

            $sale->save();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['error' => 'No se pudo registrar la venta aprobada.'], 500);
        }

        // Ingreso a Tesorería solo tras la aprobación de MercadoPago; si falla, la venta no se afecta.
        TreasuryHooks::recordOnlineSaleIncome($sale);

        return response()->json([
            'status' => $payment->status,
            'message' => $payment->status_detail,
            'sale_id' => $sale->id,
            'payer' => [
                'names' => $sale->clie_full_name,
                'email' => $sale->email,
                'document_type' => $sale->identification_type,
                'document_number' => $sale->identification_number,
            ],
        ]);
    }

    public function cartFinalize(Request $request)
    {
        // Se carga la venta antes de validar para conocer sus cursos: de ellos
        // salen las casillas legales que la compra exige.
        $onliSale = OnliSale::with('details.item')->find((int) $request->input('sale_id'));
        $courseIds = $onliSale ? $this->courseIdsFromSale($onliSale) : [];

        // Las casillas legales se exigen con las mismas reglas dinamicas del
        // bloque F (las que exigen los cursos de la venta), igual que en la
        // ficha y en el cobro.
        $validator = Validator::make($request->all(), array_merge([
            'sale_id' => 'required|integer|exists:onli_sales,id',
            'account_mode' => 'required|in:login,create',
            'email' => 'required|email',
            'password' => 'nullable|string|min:6',
            'names' => 'required_if:account_mode,create|nullable|string|max:255',
            'dni' => 'required_if:account_mode,create|nullable|string|max:20',
            'invoice_type' => 'required|in:boleta,factura',
            'invoice_name' => 'required_if:invoice_type,boleta|nullable|string|max:255',
            'invoice_dni' => 'required_if:invoice_type,boleta|nullable|string|max:20',
            'invoice_email' => 'nullable|email',
            'invoice_ruc' => 'required_if:invoice_type,factura|nullable|string|max:20',
            'invoice_business_name' => 'required_if:invoice_type,factura|nullable|string|max:255',
            'invoice_address' => 'nullable|string|max:255',
        ], LegalChecks::rules($courseIds)), LegalChecks::messages($courseIds));

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $onliSale = OnliSale::with('details.item')->findOrFail($validated['sale_id']);

        if ($onliSale->response_status !== 'approved') {
            return response()->json(['error' => 'El pago aun no fue aprobado.'], 422);
        }

        if ($onliSale->nota_sale_id) {
            return response()->json(['error' => 'Esta venta ya fue finalizada.'], 422);
        }

        if ($validated['account_mode'] === 'create') {
            if (User::where('email', $validated['email'])->exists()) {
                return response()->json(['error' => 'Este email ya tiene una cuenta. Elige iniciar sesion.'], 422);
            }

            $existingPerson = Person::where('number', $validated['dni'])->first();
            if ($existingPerson && User::where('person_id', $existingPerson->id)->exists()) {
                return response()->json(['error' => 'Este DNI ya tiene una cuenta. Elige iniciar sesion.'], 422);
            }
        }

        DB::beginTransaction();
        try {
            if ($validated['account_mode'] === 'login') {
                if (!Auth::attempt(['email' => $validated['email'], 'password' => $validated['password'] ?? ''])) {
                    DB::rollBack();
                    return response()->json(['error' => 'El email o la contrasena no son correctos.'], 422);
                }

                $request->session()->regenerate();
                $user = Auth::user();
                $person = Person::findOrFail($user->person_id);
            } else {
                $personData = [
                    'document_type_id' => 1,
                    'short_name' => $validated['names'],
                    'full_name' => $validated['names'],
                    'number' => $validated['dni'],
                    'telephone' => null,
                    'email' => $validated['email'],
                    'is_provider' => false,
                    'is_client' => true,
                    'names' => $validated['names'],
                    'gender' => 'M',
                    'status' => true,
                ];
                $person = Person::updateOrCreate(
                    ['document_type_id' => 1, 'number' => $validated['dni']],
                    $personData
                );

                $userData = [
                    'name' => $person->names ?: $person->full_name,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password'] ?: $validated['dni']),
                    'person_id' => $person->id,
                ];
                $user = User::create($userData);

                Auth::login($user);

                if (!$user->hasRole('Alumno')) {
                    $role = Role::where('name', 'Alumno')->first();
                    if ($role) {
                        $user->assignRole($role);
                    }
                }
            }

            $student = AcaStudent::firstOrCreate(
                ['person_id' => $person->id],
                ['student_code' => $person->number ?: $person->id, 'new_student' => true]
            );

            $saleNote = $this->createCartSaleNote($onliSale, $person, $validated);
            $onliSale->person_id = $person->id;
            $onliSale->email = $onliSale->email ?: $person->email;
            $onliSale->clie_full_name = $onliSale->clie_full_name ?: $person->full_name;
            $onliSale->nota_sale_id = $saleNote->id;
            $onliSale->save();

            foreach ($onliSale->details as $detail) {
                $item = $detail->item ?: OnliItem::find($detail->onli_item_id);
                if (!$item) {
                    continue;
                }

                AcaCapRegistration::firstOrCreate(
                    ['student_id' => $student->id, 'course_id' => $item->item_id],
                    [
                        'status' => true,
                        'modality_id' => 3,
                        'unlimited' => true,
                        'sale_note_id' => $saleNote->id,
                        'amount_paid' => $detail->price,
                    ]
                );

                $course = AcaCourse::find($item->item_id);
                SaleProduct::create([
                    'sale_id' => $saleNote->id,
                    'product_id' => $item->item_id,
                    'product' => json_encode($course ?: $item),
                    'saleProduct' => json_encode([
                        'onli_item_id' => $item->id,
                        'item_id' => $item->item_id,
                        'name' => $item->name,
                        'price' => (float) $detail->price,
                        'quantity' => (float) $detail->quantity,
                        'student_id' => $student->id,
                    ]),
                    'price' => $detail->price,
                    'discount' => 0,
                    'quantity' => $detail->quantity,
                    'total' => round($detail->price * $detail->quantity, 2),
                    'entity_name_product' => AcaCourse::class
                ]);
            }

            PersonUserPersistenceVerifier::verify(
                $person,
                $user,
                $validated['account_mode'] === 'create'
                    ? $personData
                    : [
                        'document_type_id' => $person->document_type_id,
                        'number' => $person->number,
                        'full_name' => $person->full_name,
                        'email' => $person->email,
                    ],
                $validated['account_mode'] === 'create'
                    ? $userData
                    : [
                        'person_id' => $person->id,
                        'email' => $user->email,
                    ]
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['error' => 'No se pudo finalizar la compra.'], 500);
        }

        try {
            Mail::to($onliSale->email ?: $person->email)
                ->queue(new ConfirmPurchaseMail(OnliSale::with('details.item')->where('id', $onliSale->id)->first()));
        } catch (\Throwable $e) {
            $onliSale->email_sent = false;
            $onliSale->save();
        }

        return response()->json([
            'url' => route('web_thanks', $onliSale->id)
        ]);
    }

    private function cartItemsFromIds(array $ids)
    {
        $items = OnliItem::whereIn('id', $ids)->get()->keyBy('id');

        if ($items->count() !== count($ids)) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json(['error' => 'Uno o mas productos del carrito ya no estan disponibles.'], 422)
            );
        }

        return collect($ids)->map(fn ($id) => $items[(int) $id]);
    }

    /**
     * Cursos de los items del carrito. Los items guardan la clase del modelo
     * como enlace (AcaCourse) y las filas viejas una variante con guiones.
     *
     * @return array<int, int>
     */
    private function courseIdsFromItems($items): array
    {
        $courseClasses = [
            AcaCourse::class,
            'Modules-Academic-Entities-AcaCourse',
            'Modules\\Academic\\Entities\\AcaCourse',
        ];

        return collect($items)
            ->filter(fn ($item) => $item->item_id && in_array($item->entitie ?? null, $courseClasses, true))
            ->pluck('item_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Cursos de una venta del carrito, a partir de su detalle.
     *
     * @return array<int, int>
     */
    private function courseIdsFromSale(OnliSale $onliSale): array
    {
        return $this->courseIdsFromItems($onliSale->details);
    }

    private function cartTotal($items): float
    {
        return round($items->sum(fn ($item) => (float) $item->price), 2);
    }

    private function normalizeMercadoPagoPayer(array $payer): ?array
    {
        $email = strtolower(trim($payer['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $payer['email'] = $email;

        return $payer;
    }

    private function createCartSaleNote(OnliSale $onliSale, Person $person, array $data): Sale
    {
        // El carrito se cobra por MercadoPago: se usa su medio de pago vinculado
        // a la billetera/cuenta de MercadoPago en Tesorería.
        $mercadoPagoMethodId = app(\Modules\Treasury\Services\TreasuryPaymentMethodService::class)
            ->mercadoPagoMethodId();

        $payments = $mercadoPagoMethodId ? [[
            'type' => $mercadoPagoMethodId,
            'reference' => $onliSale->mercado_payment_id,
            'amount' => (float) $onliSale->total
        ]] : [];

        $invoiceType = $data['invoice_type'] === 'factura' ? 1 : 2;
        $invoiceName = $data['invoice_type'] === 'factura'
            ? ($data['invoice_business_name'] ?? null)
            : ($data['invoice_name'] ?? $person->full_name);
        $invoiceNumber = $data['invoice_type'] === 'factura'
            ? ($data['invoice_ruc'] ?? null)
            : ($data['invoice_dni'] ?? $person->number);

        return Sale::create([
            'sale_date' => Carbon::now()->format('Y-m-d'),
            'user_id' => Auth::id(),
            'client_id' => $person->id,
            'local_id' => 1,
            'total' => $onliSale->total,
            'advancement' => $onliSale->total,
            'total_discount' => 0,
            'payments' => $payments,
            'petty_cash_id' => null,
            'status' => true,
            'physical' => 1,
            'invoice_razon_social' => $invoiceName,
            'invoice_ruc' => $invoiceNumber,
            'invoice_direccion' => $data['invoice_address'] ?? null,
            'invoice_ubigeo' => null,
            'invoice_ubigeo_description' => null,
            'invoice_type' => $invoiceType,
        ]);
    }

    public function accounts()
    {
        return view('aracode.pages.accounts');
    }

    public function servicios()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.servicios', [
            'banner' => $banner,
            'title' => $title
        ]);
    }

    public function capacitacion()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.capacitacion', [
            'banner' => $banner,
            'title' => $title
        ]);
    }

    public function suscripcion()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.suscripcion', [
            'banner' => $banner,
            'title' => $title
        ]);
    }

    public function automatizacion()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.automatizacion', [
            'banner' => $banner,
            'title' => $title
        ]);
    }

    public function agencia()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.agencia', [
            'banner' => $banner,
            'title' => $title
        ]);
    }

    public function imagenprofesional()
    {

        $banner = CmsSection::where('component_id', 'cursos_banner_area_14')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        $title = CmsSection::where('component_id', 'cursos_titulo_area_15')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->get();

        return view('aracode.pages.imagen-profesional', [
            'banner' => $banner,
            'title' => $title
        ]);
    }



    public function carrito()
    {

        return view('aracode.pages.carrito');
    }

    // ==========================================
    // ARACODE Website V2 Methods
    // ==========================================

    public function home()
    {
        return view('aracode.pages.home');
    }

    public function soluciones()
    {
        return view('aracode.pages.soluciones');
    }

    public function solucionKapta()
    {
        return view('aracode.products.kapta.index');
    }

    public function solucionFacturacion()
    {
        return view('aracode.products.kirafact.index');
    }

    public function solucionClinica()
    {
        return view('aracode.products.clinica.index');
    }

    /**
     * Ficha de Pichanguero en el corporativo: explica el producto y enlaza a su
     * web oficial. No confundir con el sitio independiente del producto, que
     * vive en /site/pichanguero (routes/pichanguero.php).
     */
    public function solucionPichanguero()
    {
        return view('aracode.products.pichanguero.index');
    }

    public function solucionDesarrollo()
    {
        return view('aracode.pages.desarrollo');
    }

    public function empresa()
    {
        return view('aracode.pages.empresa');
    }

    public function contacto()
    {
        return view('aracode.pages.contacto');
    }

    public function contactoStore(Request $request)
    {
        // Trampa antispam: si el campo oculto llega con contenido, el envío es de
        // un bot. Se responde con el mismo éxito que un envío bueno —para no
        // enseñarle dónde está la trampa— pero no se guarda ni se avisa por
        // correo. Que el campo FALTE no es sospechoso: hay envíos legítimos, sin
        // JavaScript, que no lo traen, y descartarlos en silencio sería perder
        // clientes por una regla demasiado ambiciosa.
        if (filled($request->input(self::CAMPO_TRAMPA))) {
            \Log::warning('Contacto: envío descartado por el campo trampa', [
                'campo' => self::CAMPO_TRAMPA,
                'ip' => $request->ip(),
                'email' => (string) $request->input('email'),
            ]);

            return $this->respuestaDeContactoCorrecto($request);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'service' => 'required|string|max:100',
            'message' => 'required|string|max:2000',
            // Consentimiento del titular: su dato no se guarda ni se avisa por
            // correo si no acepta el tratamiento descrito en la politica. Va al
            // final para que el navegador lo valide junto con los demas campos.
            'acepto' => ['required', 'accepted'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'Debe ingresar un email válido.',
            'service.required' => 'Seleccione un servicio.',
            'message.required' => 'El mensaje es obligatorio.',
            'acepto.required' => 'Debe aceptar la Política de Privacidad para enviar sus datos.',
            'acepto.accepted' => 'Debe aceptar la Política de Privacidad para enviar sus datos.',
        ]);

        // El captcha se valida antes de guardar nada: un envio rechazado no debe
        // dejar el mensaje guardado ni disparar correos.
        $recaptchaError = $this->recaptchaError($request);

        if ($recaptchaError !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $recaptchaError,
                    'errors' => ['g-recaptcha-response' => [$recaptchaError]],
                ], 422);
            }

            return redirect()->route('contacto')
                ->with('error', $recaptchaError)
                ->withErrors(['g-recaptcha-response' => $recaptchaError]);
        }

        try {
            // Guardar en base de datos
            $contactMessage = \App\Models\ContactMessage::create($validated);

            // Email al admin (no bloquea el registro)
            try {
                $adminEmail = config('mail.admin_email', 'contacto@aracodeperu.com');
                Mail::to($adminEmail)->queue(new \App\Mail\ContactFormMailable($validated));
            } catch (\Throwable $mailError) {
                \Log::error('Contacto: el mensaje se guardo pero no se pudo notificar por correo: ' . $mailError->getMessage(), [
                    'exception' => $mailError,
                    'email' => $validated['email'],
                ]);
            }

            // Aviso por Telegram a los destinatarios de Seguridad → Alertas.
            // El servicio nunca lanza: el mensaje ya quedo guardado.
            app(\Modules\Security\Services\ContactMessageTelegramNotifier::class)->notify($contactMessage);

            return $this->respuestaDeContactoCorrecto($request);
        } catch (\Throwable $e) {
            \Log::error('Contacto: no se pudo guardar el mensaje del formulario web: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Hubo un error al enviar el mensaje. Por favor, intenta nuevamente.'], 500);
            }
            return redirect()->route('contacto')
                ->with('error', 'Hubo un error al enviar el mensaje. Por favor, intenta nuevamente.');
        }
    }

    /**
     * Respuesta de un envío aceptado, en JSON para el modal y la página (los dos
     * envían por fetch) o como redirección cuando el navegador no ejecuta
     * JavaScript.
     */
    private function respuestaDeContactoCorrecto(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => self::MENSAJE_EXITO]);
        }

        return redirect()->route('contacto')->with('success', self::MENSAJE_EXITO);
    }

    /**
     * Valida el reCAPTCHA de /contacto.
     *
     * - Sin claves en el .env devuelve null: el captcha no existe y el formulario
     *   se comporta exactamente igual que antes.
     * - Si Google no responde (timeout, DNS, error 500) tampoco bloquea el envio:
     *   se registra en el log para saber que ese mensaje paso sin captcha.
     */
    private function recaptchaError(Request $request): ?string
    {
        $siteKey = config('services.recaptcha.site_key');
        $secretKey = config('services.recaptcha.secret_key');

        if (blank($siteKey) || blank($secretKey)) {
            return null;
        }

        $token = $request->input('g-recaptcha-response');

        if (blank($token)) {
            return config('services.recaptcha.version', 'v3') === 'v2'
                ? 'Marca la casilla "No soy un robot" para enviar el mensaje.'
                : 'No pudimos validar el captcha. Recarga la pagina e intentalo de nuevo.';
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            $result = $response->json() ?? [];
        } catch (\Throwable $e) {
            \Log::error('Contacto: no se pudo consultar la verificacion del reCAPTCHA, el mensaje pasa sin captcha: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return null;
        }

        if (($result['success'] ?? false) !== true) {
            \Log::warning('Contacto: reCAPTCHA rechazado', [
                'error_codes' => $result['error-codes'] ?? [],
                'ip' => $request->ip(),
            ]);

            return 'No pudimos verificar que no eres un robot. Intenta enviar el mensaje nuevamente.';
        }

        return null;
    }

    public function blog_index(Request $request)
    {
        $categories = \Modules\Blog\Entities\BlogCategory::where('status', true)->get();

        $query = \Modules\Blog\Entities\BlogArticle::with('category')->with('author')
            ->where('status', true);

        if ($categoryId = $request->get('category')) {
            $query->where('category_id', $categoryId);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('short_description', 'like', "%{$search}%")
                  ->orWhere('content_text', 'like', "%{$search}%");
            });
        }

        $articles = $query->latest('created_at')->paginate(9);

        $popular_articles = \Modules\Blog\Entities\BlogArticle::with('category')
            ->where('status', true)
            ->orderByDesc('views')
            ->take(5)
            ->get();

        return view('aracode.pages.blog', [
            'categories' => $categories,
            'articles' => $articles,
            'popular_articles' => $popular_articles,
            'search' => $search ?? null,
            // Paises del selector del modal de registro de lectores.
            'countries' => Country::where('status', true)->orderBy('description')->get(),
        ]);
    }

    public function blogSubscriberStore(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            // El newsletter solo se guarda si el titular acepta recibir estas
            // comunicaciones: la casilla es la prueba del consentimiento.
            'acepto' => ['required', 'accepted'],
        ], [
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'Debe ingresar un email válido.',
            'acepto.required' => 'Debe aceptar recibir el newsletter para suscribirse.',
            'acepto.accepted' => 'Debe aceptar recibir el newsletter para suscribirse.',
        ]);

        try {
            $subscriber = \App\Models\BlogSubscriber::updateOrCreate(
                ['email' => $validated['email']],
                [
                    'name' => $request->get('name', ''),
                    'status' => 'active',
                    'source' => 'blog-sidebar',
                ]
            );

            // Emails como tarea secundaria (no bloquean el registro)
            try {
                Mail::to($validated['email'])->queue(new \App\Mail\BlogSubscriberWelcomeMail(
                    $subscriber->name ?: 'Suscriptor',
                    $validated['email']
                ));
            } catch (\Throwable $mailError) {
                \Log::error('Suscripcion: el suscriptor se guardo pero no se pudo enviar el correo de bienvenida: ' . $mailError->getMessage(), [
                    'exception' => $mailError,
                    'email' => $validated['email'],
                ]);
            }

            try {
                $adminEmail = config('mail.admin_email', 'contacto@aracodeperu.com');
                Mail::to($adminEmail)->queue(new \App\Mail\BlogSubscriberAdminMail(
                    $subscriber->name ?: 'Sin nombre',
                    $validated['email']
                ));
            } catch (\Throwable $mailError) {
                \Log::error('Suscripcion: el suscriptor se guardo pero no se pudo avisar al admin: ' . $mailError->getMessage(), [
                    'exception' => $mailError,
                    'email' => $validated['email'],
                ]);
            }
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => '¡Gracias por suscribirte! Revisa tu correo para recibir nuestros mejores artículos.']);
            }
            return back()->with('success', '¡Gracias por suscribirte! Revisa tu correo para recibir nuestros mejores artículos.');
        } catch (\Throwable $e) {
            \Log::error('Suscripcion: no se pudo guardar el suscriptor del blog: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Hubo un error al procesar tu suscripción. Por favor, intenta nuevamente.'], 500);
            }
            return back()->with('error', 'Hubo un error al procesar tu suscripción. Por favor, intenta nuevamente.');
        }
    }

    public function blog_article($url)
    {
        $article = \Modules\Blog\Entities\BlogArticle::with('author', 'category')
            ->where('url', $url)
            ->where('status', true)
            ->firstOrFail();

        // El conteo de vistas NO ocurre al renderizar: se registra en
        // blog_article_view(), para que el navegador pueda decidir con
        // localStorage si corresponde contarla (una vez por dia por articulo).

        $categories = \Modules\Blog\Entities\BlogCategory::where('status', true)->get();

        $latest_articles = \Modules\Blog\Entities\BlogArticle::with('author')
            ->where('status', true)
            ->where('id', '!=', $article->id)
            ->latest('created_at')
            ->take(4)
            ->get();

        $popular_articles = \Modules\Blog\Entities\BlogArticle::with('category')
            ->where('status', true)
            ->where('id', '!=', $article->id)
            ->orderByDesc('views')
            ->take(5)
            ->get();

        $articlesByCategory = [];
        foreach ($categories as $category) {
            $articlesByCategory[$category->id] = \Modules\Blog\Entities\BlogArticle::where('category_id', $category->id)
                ->where('status', true)
                ->orderByDesc('created_at')
                ->get();
        }

        return view('aracode.pages.blog-articulo', [
            'article' => $article,
            'categories' => $categories,
            'latest_articles' => $latest_articles,
            'popular_articles' => $popular_articles,
            'articlesByCategory' => $articlesByCategory,
            // Paises del selector del modal de registro de lectores.
            'countries' => Country::where('status', true)->orderBy('description')->get(),
        ]);
    }

    /**
     * Descarga el PDF adjunto de una entrada del blog.
     *
     * La ruta exige sesion (middleware auth). El archivo se sirve desde el
     * disco publico con el nombre del articulo, sin exponer la ruta interna.
     */
    public function blog_article_pdf($url)
    {
        $article = \Modules\Blog\Entities\BlogArticle::where('url', $url)
            ->where('status', true)
            ->first();

        if (! $article || ! $article->pdf_path) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($article->pdf_path)) {
            abort(404);
        }

        return $disk->download(
            $article->pdf_path,
            Str::slug($article->title).'.pdf'
        );
    }

    /**
     * Registra la vista de un articulo del blog.
     *
     * Vive aparte del render a proposito: el navegador guarda en localStorage una
     * marca por articulo (una vez por dia) y solo llama a esta ruta si le toca
     * contar. Sin la marca (JavaScript desactivado, otro navegador, incognito o
     * almacenamiento borrado) la vista no se registra.
     */
    public function blog_article_view($url)
    {
        $article = \Modules\Blog\Entities\BlogArticle::where('url', $url)
            ->where('status', true)
            ->first();

        if (! $article) {
            return response()->json([
                'success' => false,
                'message' => 'Articulo no encontrado.',
            ], 404);
        }

        $article->increment('views');

        return response()->json([
            'success' => true,
            'views' => (int) $article->views,
        ]);
    }

    public function casosExito()
    {
        return view('aracode.pages.casos-exito');
    }

    public function faq()
    {
        return view('aracode.pages.faq');
    }

    public function trabajaNosotros()
    {
        return view('aracode.pages.trabaja-nosotros');
    }

    public function politicaPrivacidad()
    {
        return view('aracode.pages.politica-privacidad');
    }

    public function terminosCondiciones()
    {
        return view('aracode.pages.terminos-condiciones');
    }

    public function libroReclamaciones()
    {
        return view('aracode.pages.libro-reclamaciones');
    }

    public function politicaCookies()
    {
        return view('aracode.pages.politica-cookies');
    }

    public function portafolio()
    {
        return view('aracode.pages.portafolio');
    }

    public function precios()
    {
        return view('aracode.pages.precios');
    }

    public function equipo()
    {
        return view('aracode.pages.equipo');
    }


    public function pay($sale = null)
    {
        // Ruta web_pagar: retorno tras crear una venta online. La vista
        // pages/pay no existe; se resuelve con el flujo actual del checkout.
        $sale = $sale ? OnliSale::find($sale) : null;

        if (! $sale) {
            return redirect()->route('web_carrito');
        }

        if ($sale->response_status === 'approved') {
            return redirect()->route('web_gracias_por_cursos', $sale->id);
        }

        // Venta pendiente: el carrito permite reintentar el pago con el
        // checkout de MercadoPago activo.
        return redirect()->route('web_carrito');
    }

    /**
     * Registra/actualiza el carrito abandonado desde el checkout publico.
     */
    public function cartAbandonedStore(Request $request)
    {
        $data = $request->only([
            'client_id', 'phone_country', 'phone', 'name', 'email',
            'cart_items', 'cart_total',
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
        ]);

        if (blank($data['client_id'] ?? null) || (blank($data['phone'] ?? null) && blank($data['email'] ?? null))) {
            return response()->json(['ok' => false], 422);
        }

        $cart = OnliCarritoAbandonado::updateOrCreate(
            ['client_id' => $data['client_id']],
            $data + ['paid' => false]
        );

        return response()->json(['ok' => true, 'id' => $cart->id]);
    }

    public function pagar_auth(Request $request){ //pago cuando es usuario autenticado

        $personInvoice = $request->only([
            'names',
            'ruc',
            'dni',
            'nombreCompleto',
            'document_type',
            'razonSocial',
            'email',
            'statusRuc',
            'conditionRuc'
        ]);

        // Convertir a JSON
        $personInvoice = json_encode($personInvoice);
        $productids = $request->get('item_id');
        $person = Person::where('id', Auth::user()->person_id)->first();
        $comprador_nombre = $person->full_name;
        $comprador_telefono = $person->telephone;
        $comprador_email = $request->get('email');
        $student = AcaStudent::where('person_id', $person->id)->first();

        $preference_id = null;

        try {
            DB::beginTransaction();
            MercadoPagoConfig::setAccessToken(config('services.mercadopago.token'));
            $client = new PreferenceClient();
            $items = [];
            $products = [];
            $total = 0;
            $type_doc = "";
            if(Auth::user()->document_type_id == 1) $type_doc = "DNI";
            if(Auth::user()->document_type_id == 2) $type_doc = "RUC";
            if(Auth::user()->document_type_id == 3) $type_doc = "PASAPORTE";
            if(Auth::user()->document_type_id == 4) $type_doc = "CARNET DE EXTRANJERIA";

            $user = Auth::user();
            $person = Person::where('id', $user->person_id)->first();

            $sale = OnliSale::create([
                'module_name'                   => 'Onlineshop',
                'person_id'                     => $person->id,
                'clie_full_name'                => $comprador_nombre,
                'phone'                         => $comprador_telefono,
                'email'                         => $comprador_email,
                'response_status'               => 'pendiente',
            ]);

            $productquantity = 1;

            foreach ($productids as $key => $id) {

                $product = OnliItem::find($id);

                //$this->matricular_curso($product, $student); //poner esto al final de pagar!!!!! revisar

                array_push($items, [
                    'id' => $id,
                    'title' => $product->name,
                    'quantity'      => floatval($productquantity),
                    'currency_id'   => 'PEN',
                    'unit_price'    => floatval($product->price)
                ]);

                array_push($products, [
                    'image' => $product->image,
                    'name' => $product->name,
                    'item_id' => $product->item_id,
                    'student_id' => $student->id,
                    'price' => floatval($product->price),
                    'quantity'      => floatval($productquantity),
                    'total' => (floatval($productquantity) * floatval($product->price))
                ]);

                $total = $total + (floatval($productquantity) * floatval($product->price));

                OnliSaleDetail::create([
                    'sale_id'       => $sale->id,
                    'item_id'       => $product->item_id,
                    'entitie'       => $product->entitie,
                    'price'         => $product->price,
                    'quantity'      => floatval($productquantity),
                    'onli_item_id'  => $id
                ]);
            }

            $preference = $client->create([
                "items" => $items,
            ]);

            $preference_id =  $preference->id;
            ///dd($preference);
            DB::commit();
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            // Manejar la excepción
            DB::rollback();
            $response = $e->getApiResponse();
        }


        return view('aracode.pages.pagar', [
            'preference' => $preference_id,
            'products' => $products,
            'total' => $total,
            'sale_id' => $sale->id,
            'student_id' => $student->id,
            'personInvoice' => $personInvoice,
        ]);
    }

    public function pagar(Request $request)
    {
        $personInvoice = $request->only([
            'names',
            'ruc',
            'dni',
            'nombreCompleto',
            'document_type',
            'razonSocial',
            'email',
            'statusRuc',
            'conditionRuc'
        ]);

        // Convertir a JSON
        $personInvoice = json_encode($personInvoice);

        $validator = Validator::make($request->all(), [
            'names' => 'required|string|max:255',
            'app' => 'required|string|max:255',
            'apm' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'dni' => 'required|numeric|unique:people,number',
            'phone' => 'required|string|max:255',
            'email' => 'required|unique:people,email',
            'password' => 'required|string|min:8',
            'password2' => 'required|string|min:8|same:password',
        ], [
            // Mensajes personalizados
            'dni.required' => 'El campo DNI es obligatorio.',
            'dni.numeric' => 'El campo DNI debe ser un número.',
            'dni.unique' => 'El DNI ingresado ya está registrado.',
            'password.required' => 'El campo contraseña es obligatorio.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password2.required' => 'El campo repetir contraseña es obligatorio.',
            'password2.same' => 'Las contraseñas no coinciden.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        }


        //dd($request->all());

        $productids = $request->get('item_id');

        $comprador_nombre = $request->get('names');
        $comprador_telefono = $request->get('phone');
        $comprador_email = $request->get('email');

        $preference_id = null;

        try {
            DB::beginTransaction();
            MercadoPagoConfig::setAccessToken(config('services.mercadopago.token'));
            $client = new PreferenceClient();
            $items = [];
            $products = [];
            $total = 0;

            $personData = [
                'document_type_id' => $request->get('type'),
                'short_name' => $comprador_nombre,
                'full_name' => $comprador_nombre . ' ' . $request->get('app') . ' ' . $request->get('apm'),
                'number' => $request->get('dni'),
                'telephone' => $comprador_telefono,
                'email' => $comprador_email,
                'is_provider' => false,
                'is_client' => true,
                'names' => $comprador_nombre,
                'father_lastname' => $request->get('app'),
                'mother_lastname' => $request->get('apm'),
                'gender' => 'M',
                'status' => true
            ];
            $person = Person::create($personData);

            $user = User::firstOrNew(['email' => $person->email]);
            $createdAccount = false;
            $userData = null;

            if ($user->exists) {
                // El usuario ya existe, redirige al usuario a iniciar sesión
                if (Auth::check()) {
                } else {
                    return redirect()->route('login')->with('message', 'Este correo electrónico ya está registrado. Por favor, inicia sesión.');
                }
            } else {
                $userData = [
                    'name' => $person->names,
                    'email' => $person->email,
                    'password' => Hash::make($request->get('password')),
                    'person_id' => $person->id
                ];
                $user = User::create($userData);
                $createdAccount = true;
                Auth::login($user);
                //asignar el rol de estudiante....
                if (!$user->hasRole('Alumno')) {
                    $role = Role::where('name', 'Alumno')->first();
                    $user->assignRole($role);
                }
            }

            $sale = OnliSale::create([
                'module_name'                   => 'Onlineshop',
                'person_id'                     => $person->id,
                'clie_full_name'                => $comprador_nombre,
                'phone'                         => $comprador_telefono,
                'email'                         => $comprador_email,
                'response_status'               => 'pendiente',
            ]);

            $productquantity = 1;

            $student = AcaStudent::firstOrCreate(
                ['person_id' => $person->id],
                ['student_code' => $person->number, 'status' => true]
            );

            foreach ($productids as $key => $id) {

                $product = OnliItem::find($id);

                //$this->matricular_curso($product, $student); //poner esto al final de pagar!!!!! revisar

                array_push($items, [
                    'id' => $id,
                    'title' => $product->name,
                    'quantity'      => floatval($productquantity),
                    'currency_id'   => 'PEN',
                    'unit_price'    => floatval($product->price)
                ]);

                array_push($products, [
                    'image' => $product->image,
                    'name' => $product->name,
                    'price' => floatval($product->price),
                    'student_id' => $student->id,
                    'item_id'       => $product->item_id,
                    'quantity'      => floatval($productquantity),
                    'total' => (floatval($productquantity) * floatval($product->price))
                ]);

                $total = $total + (floatval($productquantity) * floatval($product->price));

                OnliSaleDetail::create([
                    'sale_id'       => $sale->id,
                    'item_id'       => $product->item_id,
                    'entitie'       => $product->entitie,
                    'price'         => $product->price,
                    'quantity'      => floatval($productquantity),
                    'onli_item_id'  => $id
                ]);
            }

            $preference = $client->create([
                "items" => $items,
            ]);

            // $preference->back_urls = array(
            //     "success" => route('web_gracias_por_comprar_tu_entrada', $sale->id),
            //     // "failure" => "http://www.tu-sitio/failure",
            //     // "pending" => "http://www.tu-sitio/pending"
            // );

            $preference_id =  $preference->id;
            ///dd($preference);

            if ($createdAccount) {
                PersonUserPersistenceVerifier::verify($person, $user, $personData, $userData);
            }

            DB::commit();
        } catch (\MercadoPago\Exceptions\MPApiException $e) {
            // Manejar la excepción
            Auth::logout();
            DB::rollback();
            $response = $e->getApiResponse();
        }

        return view('aracode.pages.pagar', [
            'preference' => $preference_id,
            'products' => $products,
            'total' => $total,
            'sale_id' => $sale->id,
            'student_id' => $student->id,
            'personInvoice' => $personInvoice,
        ]);
    }

    public function thanks($id)
    {


            $sale = OnliSale::with('details.item')->where('id', $id)->first();

            if ($sale) {
                // Obtener los onli_item_id de los detalles de la venta
                $itemIds = $sale->details->pluck('onli_item_id')->toArray();

                // Obtener los cursos (OnliItem) que coincidan con los onli_item_id
                $courses = OnliItem::whereIn('id', $itemIds)->get();
                $total = $sale->details->sum(function ($detail) {
                    return (float) $detail->price * (float) $detail->quantity;
                });

                if ((float) $sale->total <= 0 && $total > 0) {
                    $sale->total = round($total, 2);
                    $sale->save();
                }
            } else {
                // Si no se encuentra la venta, inicializar cursos como una colección vacía
                $courses = collect();
                $total = 0;
            }

            return view('aracode.pages.thanks', [
                'sale' => $sale,
                'courses' => $courses,
                'total' => round($total, 2),
            ]);
    }

    public function email()
    {
        return view('layouts.email_gratitude');
    }


    public function privacidad()
    {

        $banner = CmsSection::where('component_id', 'nosotros_banner_area_11')  //siempre cambiar el id del componente
            ->join('cms_section_items', 'section_id', 'cms_sections.id')
            ->join('cms_items', 'cms_section_items.item_id', 'cms_items.id')
            ->select(
                'cms_items.content',
                'cms_section_items.position'
            )
            ->orderBy('cms_section_items.position')
            ->first();

        return view('aracode.pages.politicas-de-privacidad', [
            'banner' => $banner
        ]);
    }

    public function claims()
    {

        return view('aracode.pages.complaints-book');
    }

    public function eclaims()
    {

        return view('emails/e-complaints_book');
    }

    public function construction()
    {
        return view('aracode.pages.construction');
    }

    public function processPayment(Request $request, $id)
    {
        MercadoPagoConfig::setAccessToken(config('services.mercadopago.token'));

        $client = new PaymentClient();
        $sale = OnliSale::find($id);

        if ($sale->response_status == 'approved') {
            return response()->json(['error' => 'el pedido ya fue procesado, ya no puede volver a pagar'], 412);
        } else {
            try {

                $payment = $client->create([
                    "token" => $request->get('token'),
                    "issuer_id" => $request->get('issuer_id'),
                    "payment_method_id" => $request->get('payment_method_id'),
                    "transaction_amount" => (float) $request->get('transaction_amount'),
                    "installments" => $request->get('installments'),
                    "payer" => $request->get('payer')
                ]);

                if ($payment->status == 'approved') {

                    $sale->email = $request->get('payer')['email'];
                    $sale->total = $request->get('transaction_amount');
                    $sale->identification_type = $request->get('payer')['identification']['type'];
                    $sale->identification_number = $request->get('payer')['identification']['number'];
                    $sale->response_status = $payment->status;
                    $sale->response_id = $request->get('collection_id');
                    $sale->response_date_approved = Carbon::now()->format('Y-m-d');
                    $sale->response_payer = json_encode($request->all());
                    $sale->response_payment_method_id = $request->get('payment_type');
                    $sale->mercado_payment_id = $payment->id;
                    $sale->mercado_payment = json_encode($payment);

                    ///enviar correo
                    Mail::to($sale->email)
                        ->queue(new ConfirmPurchaseMail(OnliSale::with('details.item')->where('id', $id)->first()));

                    $sale->save();
                    $this->enviar_correo_con_cursos($id);

                    return response()->json([
                        'status' => $payment->status,
                        'message' => $payment->status_detail,
                        'url' => route('web_gracias_por_cursos', $sale->id) // AQUI solo la ruta q muestre datos de la compra
                    ]);
                } else {

                    $sale->delete();
                    return response()->json([
                        'status' => $payment->status,
                        'message' => $payment->status_detail,
                        'url' => route('web_pagar')
                    ]);
                }
            } catch (\MercadoPago\Exceptions\MPApiException $e) {
                // Manejar la excepción
                $response = $e->getApiResponse();
                $content  = $response->getContent();

                $message = $content['message'];
                return response()->json(['error' => 'Error al procesar el pago: ' . $message], 412);
            }
        }
    }

    public function graciasCompra($id)
    {
        $sale = OnliSale::where('id', $id)->with('details.item')->first();
        $person = Person::where('id', $sale->person_id)->first();
        $details = $sale->details;
        $itemIds = $details->pluck('item_id')->toArray();
        $products = OnliItem::whereIn('item_id', $itemIds)->get();
        //$student = AcaStudent::where('person_id', $person->id)->first();

        $courses = [];
        foreach ($details as $k => $detail) {
            $item = OnliItem::find($detail->onli_item_id);
            $courses[$k] = [
                'image'       => $item->image,
                'name'        => $item->name,
                'description' => $item->description,
                'type'        => $item->additional,
                'modality'    => $item->additional1,
                'price'      => $item->price
            ];
        }

        return view('aracode.pages.gracias', [
            'products' => $products,
            'sale' => $sale,
            'person' => $person,
        ]);
    }

    private function enviar_correo_con_cursos($sale_id)
    {
        $sale = OnliSale::where('id', $sale_id)->with('details.item')->first();
        $person = Person::where('id', $sale->person_id)->first();
        $details = $sale->details;
        //$itemIds = $details->pluck('item_id')->toArray();
        //        $products = OnliItem::whereIn('item_id', $itemIds)->get();
        // $student = AcaStudent::where('person_id', $person->id)->first();

        $courses = [];
        foreach ($details as $k => $detail) {
            $item = OnliItem::find($detail->onli_item_id);
            $courses[$k] = [
                'image'       => $item->image,
                'name'        => $item->name,
                'description' => $item->description,
                'type'        => $item->additional,
                'modality'    => $item->additional1,
                'price'      => $item->price
            ];
        }

        //////////codigo enviar correo /////
        Mail::to($person->email)
            ->queue(new StudentRegistrationMailable([
                'courses'   => $courses,
                'names'     => $person->names,
                'email'      => $person->email,
                'password'  => $person->number
            ]));
    }

    private function matricular_curso($producto, $student)
    {

        $course_id = $producto->item_id;

        $registration = AcaCapRegistration::create([
            'student_id' => $student->id,
            'course_id' => $course_id,
            'status' => true,
            'modality_id' => 3,
            'unlimited' => true
        ]);
    }

    public function storeCourseFree(Request $request)
    {

        // 🔹 VALIDACIÓN
        $validator = Validator::make($request->all(), [
            'courseFree' => 'required',
            'courseInterest' => 'required',
            'nombres' => 'required|string|max:255',
            'apaterno' => 'required|string|max:255',
            'amaterno' => 'required|string|max:255',
            'tidocumento' => 'required',
            'numero' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($request) {
                    // Validar combinación única de tipo documento + número
                    $exists = DB::table('people')
                        ->where('document_type_id', $request->tidocumento)
                        ->where('number', $value)
                        ->exists();

                    if ($exists) {
                        $fail('El número de documento ya está registrado para este tipo de documento.');
                    }
                },
            ],
            'email' => 'required|email|unique:people,email',
            'phone' => 'required|string|max:20',
            'pais' => 'required',
            'ciudad' => 'required',
            'genero' => 'required',
            'fecha_nacimiento' => 'required',
            'politicas' => 'accepted', // debe estar marcado
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'email.email' => 'Debe ingresar un correo electrónico válido.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'politicas.accepted' => 'Debe aceptar las políticas para continuar.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        $ubigeo = null;
        if($request->ubigeo != null){
            $ubigeo = $request->ubigeo."0101";
        }
        DB::beginTransaction();
        try {
            // 🔹 REGISTRO EN TABLA people
            $personData = [
                'short_name' => $request->nombres,
                'full_name' => $request->apaterno. ' '.$request->amaterno.' '.$request->nombres,
                'document_type_id' => $request->tidocumento,
                'names' => $request->nombres,
                'father_lastname' => $request->apaterno,
                'mother_lastname' => $request->amaterno,
                'number' => $request->numero,
                'telephone' => $request->phone,
                'email' => $request->email,
                'country_id' => $request->pais,
                'status' => true,
                'ubigeo' => $ubigeo ?? null,
                'ubigeo_description' => $request->ciudad ?? null,
                'gender' => $request->genero ?? null,
                'birthdate' => $request->fecha_nacimiento ?? null
            ];
            $person = Person::create($personData);

            // 🔹 REGISTRO EN TABLA aca_students
            $student = AcaStudent::create([
                'student_code' => $request->numero,
                'person_id' => $person->id,
                'new_student' => true,
                'arrival_source_id' => 1,
                'arrival_source_information' => '01'
            ]);

            // 🔹 REGISTRO EN TABLA aca_cap_registrations
            AcaCapRegistration::create([
                'student_id' => $student->id,
                'course_id' => $request->courseFree,
                'status' => true,
                'certificate_date' => Carbon::now(),
                'arrival_source_id' => 1,
                'arrival_source_information' => '01'
            ]);

            $coursesInterest = $request->courseInterest ?? [];

            if(count($coursesInterest) > 0){
                foreach($coursesInterest as $course){
                    AcaStudentCoursesInterest::create([
                        'student_id' => $student->id,
                        'course_id' => $course,
                        'status' => 0
                    ]);
                }
            }


            // 🔹 REGISTRO EN TABLA users
            $userData = [
                'name' => $request->nombres,
                'email' => $request->email,
                'email_verified_at' => Carbon::now(),
                'password' => Hash::make($request->numero),
                'local_id' => 1,
                'person_id' => $person->id,
                'status' => true,
                'updated_information' => false,
                'tour_completed' => true,
            ];
            $user = User::create($userData);

            $courses = [];
            $item = OnliItem::where('item_id', '=', $request->courseInterest)->first();
            $courses[0] = [
                'image'       => $item->image,
                'name'        => $item->name,
                'description' => $item->description,
                'type'        => $item->additional,
                'modality'    => $item->additional1,
                'price'      => "Gratis",
            ];

            //////////codigo enviar correo /////
            Mail::to($request->email)->queue(new StudentRegistrationMailable([
                'courses'   => $courses,
                'names'     => $request->nombres,
                'user'      => $request->email,
                'password'  => $request->numero,
            ]));

            PersonUserPersistenceVerifier::verify(
                $person,
                $user,
                $personData,
                [
                    'document_type_id' => $request->tidocumento,
                    'number' => $request->numero,
                    'short_name' => $request->nombres,
                    'full_name' => $request->apaterno . ' ' . $request->amaterno . ' ' . $request->nombres,
                    'names' => $request->nombres,
                    'father_lastname' => $request->apaterno,
                    'mother_lastname' => $request->amaterno,
                    'telephone' => $request->phone,
                    'email' => $request->email,
                    'country_id' => $request->pais,
                    'status' => true,
                    'ubigeo' => $ubigeo,
                    'ubigeo_description' => $request->ciudad ?? null,
                    'gender' => $request->genero ?? null,
                    'birthdate' => $request->fecha_nacimiento ?? null,
                ],
                [
                    'name' => $request->nombres,
                    'email' => $request->email,
                    'person_id' => $person->id,
                    'status' => true,
                    'updated_information' => false,
                    'tour_completed' => true,
                ]
            );

            // 3. CONFIRMACIÓN (COMMIT)
            DB::commit();

            // El registro de curso gratis o webinar siempre crea una cuenta nueva con el
            // perfil pendiente, asi que aqui no se avisa a n8n: el aviso sale cuando la
            // persona complete su perfil obligatorio, y ese payload ya lleva este curso
            // en el bloque 'cursos'.

            // 🔹 MENSAJE DE ÉXITO
            return redirect()->back()->with('success', 'Registro completado exitosamente, Revisa tu correo donde recibirás mas información.');

        } catch (\Throwable $th) {
             // 5. REVERSIÓN (ROLLBACK) si algo falla
             DB::rollBack();
             dd($th);
            return redirect()->back()->with('fail', 'Registro fallido Reintentar.');
        }

    }
}
