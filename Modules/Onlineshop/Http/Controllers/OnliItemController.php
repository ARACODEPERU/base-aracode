<?php

namespace Modules\Onlineshop\Http\Controllers;

use App\Models\Parameter;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaCourse;
use Modules\Onlineshop\Entities\OnliItem;
use Modules\Academic\Entities\AcaModality;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Facades\DB;
use Modules\Academic\Entities\AcaCategoryCourse;
use Modules\Onlineshop\Entities\OnliItemSpecification;
use Modules\Academic\Entities\AcaCourseLanding;
use Modules\Academic\Support\CourseSchedule;

class OnliItemController extends Controller
{
    use ValidatesRequests;

    protected $P000009; //tipo de negocio
    protected $P000010; ///token Tiny

    public function __construct()
    {
        $vallue = Parameter::where('parameter_code', 'P000009')->value('value_default');
        $this->P000009 = $vallue ?? 1;
        $this->P000010  = Parameter::where('parameter_code', 'P000010')->value('value_default');
    }

    public function index()
    {
        $items = (new OnliItem())->newQuery();
        if (request()->has('search')) {
            $items->where('name', 'like', '%' . request()->input('search') . '%');
        }
        // Un producto de un curso inactivo no se muestra: el curso manda el
        // estado y el producto queda oculto hasta que el curso se active.
        $items->where(function ($query) {
            $query->whereNotIn('entitie', [OnliItem::COURSE_ENTITIE, AcaCourse::class])
                ->orWhereHas('course', fn ($course) => $course->where('status', true));
        });

        if (request()->query('sort')) {
            $attribute = request()->query('sort');
            $sort_order = 'ASC';
            if (strncmp($attribute, '-', 1) === 0) {
                $sort_order = 'DESC';
                $attribute = substr($attribute, 1);
            }
            $items->orderBy($attribute, $sort_order);
        } else {
            $items->latest();
        }
        $items = $items->with('images');
        $items = $items->paginate(20)->onEachSide(2);
        $csrfToken = csrf_token();

        return Inertia::render('Onlineshop::Items/List', [
            'items' => $items,
            'filters' => request()->all('search'),
            'type'  => $this->P000009,
            'csrfToken' => $csrfToken
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        $courses = [];
        $courses = AcaCourse::with('category')
            ->with('modality')
            ->whereNotIn('id', function ($query) {
                $query->select('item_id')
                    ->from('onli_items')
                    ->where('onli_items.entitie', 'Modules-Academic-Entities-AcaCourse');
            })
            ->orderBy('id', 'DESC')
            ->get();

        $products = Product::with('category')
            ->whereNotIn('id', function ($query) {
                $query->select('item_id')
                    ->from('onli_items')
                    ->where('onli_items.entitie', 'App-Models-Product');
            })->orderBy('id', 'DESC')->get();

        if ($this->P000009 == 1) {
            $products = [];
        } else if ($this->P000009 == 2) {
            $courses = [];
        }

        $categories = AcaCategoryCourse::all();
        $modalities = AcaModality::all();
        $types = getEnumValues('aca_courses', 'type_description');
        $sectors = getEnumValues('aca_courses', 'sector_description');

        return Inertia::render('Onlineshop::Items/Create', [
            'courses'   => $courses,
            'products'  => $products,
            'tiny_api_key' => $this->P000010,
            'type'  => $this->P000009,
            'modalitiesCourses'    => $modalities,
            'categoriesCourses'    => $categories,
            'typesCourses'    => $types,
            'sectorsCourses'    => $sectors,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {

        $this->validate($request, [
            'item_id'                   => 'required|unique:onli_items,item_id',
            'entitie'                   => 'required',
            'name'                      => 'required|max:255',
            ///'description'               => 'required|max:255',
            'description'               => 'required',

            //'image'                     => 'required|image|mimes:jpeg,png,gif|max:2048'
        ], [
            'item_id.required' => 'Elija un Curso',
            'item_id.unique'   => 'Ya existe como item para la web',
        ]);

        if ($this->P000009 == 1) {
            $this->validate($request, [
                'category_description'      => 'required|max:255',
                'price'                     => 'required|numeric',
                //'discount'                  => 'required|max:255',
            ]);
        }

        $image_url = $request->get('image_view');
        $path = str_replace(asset('storage/'), "", $image_url);

        // El producto nace con el estado del curso elegido, para que no se
        // muestre un curso inactivo en la web.
        $status = true;
        if (in_array((string) $request->get('entitie'), [OnliItem::COURSE_ENTITIE, AcaCourse::class], true)) {
            $status = (bool) AcaCourse::whereKey($request->get('item_id'))->value('status');
        }

        $onliItem =  OnliItem::create([
            'item_id'                   => $request->get('item_id'),
            'entitie'                   => $request->get('entitie'),
            'category_description'      => $request->get('category_description'),
            'name'                      => $request->get('name'),
            'description'               => $request->get('description'),
            'scor'                      => 4,
            'price'                     => $request->get('price'),
            'discount'                  => $request->get('discount') ?? 0,
            'image'                     => $path,
            'status'                    => $status,
            'additional'                => $request->get('additional'),
            'additional1'                => $request->get('additional1'),
        ]);

        $destination = 'uploads/onlineshop/items';
        $file = $request->file('image');
        if ($file) {
            $original_name = strtolower(trim($file->getClientOriginalName()));
            $original_name = str_replace(" ", "_", $original_name);
            $extension = $file->getClientOriginalExtension();
            $file_name = $onliItem->id . '.' . $extension;
            $path = $request->file('image')->storeAs(
                $destination,
                $file_name,
                'public'
            );
            $onliItem->image = $path;
        }

        if ($this->P000009 == 3) {
            $additional2 = null;
            $data_sheet = $request->file('additional2');
            if ($data_sheet) {
                $original_name = strtolower(trim($file->getClientOriginalName()));
                $original_name = str_replace(" ", "_", $original_name);
                $extension = $file->getClientOriginalExtension();
                $file_name = $onliItem->id . '.' . $extension;
                $additional2 = $request->file('additional2')->storeAs(
                    $destination,
                    $file_name,
                    'public'
                );
            }

            $onliItem->additional2 = $additional2;
        }

        $onliItem->additional3 = $request->get('additional3');
        $onliItem->additional4 = $request->get('additional4');
        $onliItem->additional5 = $request->get('additional5');

        $onliItem->save();

        $specifications = $request->get('specifications');
        OnliItemSpecification::where('onli_item_id', $onliItem->id)->delete();

        if (count($specifications) > 0) {
            foreach ($specifications as $specification) {
                OnliItemSpecification::create([
                    'onli_item_id'  => $onliItem->id,
                    'product_id'    => $onliItem->item_id,
                    'title'         => $specification['title'],
                    'description'   => $specification['description'],
                    'additonial'    => null
                ]);
            }
        }

        return redirect()->route('onlineshop_items')
            ->with('message', __('Item creado con éxito'));
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('onlineshop::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {

        $item = OnliItem::with('specifications')->where('id', $id)->first();

        $categories = AcaCategoryCourse::all();
        $modalities = AcaModality::all();
        $types = getEnumValues('aca_courses', 'type_description');
        $sectors = getEnumValues('aca_courses', 'sector_description');

        return Inertia::render('Onlineshop::Items/Edit', [
            'item' => $item,
            'type'  => $this->P000009,
            'tiny_api_key' => $this->P000010,
            'modalitiesCourses'    => $modalities,
            'categoriesCourses'    => $categories,
            'typesCourses'    => $types,
            'sectorsCourses'    => $sectors,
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
        $id = $request->get('id');

        $this->validate($request, [
            'name'                      => 'required|max:255',
            ///'description'               => 'required|max:255',
            'description'               => 'required',
            //'image'                     => 'required|image|mimes:jpeg,png,gif|max:2048'
        ], [
            'item_id.required' => 'Elija un Curso',
            'item_id.unique'   => 'Ya existe como item para la web',
        ]);

        if ($this->P000009 == 1) {
            $this->validate($request, [
                'category_description'      => 'required|max:255',
                'price'                     => 'required|numeric'
            ]);
        }
        $OnliItem = OnliItem::find($id);

        $OnliItem->name = $request->get('name');
        $OnliItem->description = $request->get('description');
        $OnliItem->category_description = $request->get('category_description');
        $OnliItem->price = $request->get('price');
        $OnliItem->discount = $request->get('discount') ?? 0;
        $OnliItem->status = $request->get('status') ? true : false;
        $OnliItem->additional = $request->get('additional');
        $OnliItem->additional1 = $request->get('additional1');
        $OnliItem->additional2 = $request->get('additional2');
        $OnliItem->additional3 = $request->get('additional3');
        $OnliItem->additional4 = $request->get('additional4');
        $OnliItem->additional5 = $request->get('additional5');

        // $path = 'img' . DIRECTORY_SEPARATOR . 'imagen-no-disponible.jpeg';
        // $destination = 'uploads' . DIRECTORY_SEPARATOR . 'products';
        $path = $request->get('image_view');
        $destination = 'uploads/onlineshop/items';
        $file = $request->file('image');
        if ($file) {
            $original_name = strtolower(trim($file->getClientOriginalName()));
            $original_name = str_replace(" ", "_", $original_name);
            $extension = $file->getClientOriginalExtension();
            $file_name = date('YmdHis') . '.' . $extension;
            $path = $request->file('image')->storeAs(
                $destination,
                $file_name,
                'public'
            );

            $OnliItem->image = $path;
        }

        if ($this->P000009 == 3) {
            $additional2 = null;
            $data_sheet = $request->file('additional2');
            //dd($data_sheet);
            if ($data_sheet) {
                $original_name = strtolower(trim($data_sheet->getClientOriginalName()));
                $original_name = str_replace(" ", "_", $original_name);
                $extension = $data_sheet->getClientOriginalExtension();
                $file_name = $OnliItem->id . '.' . $extension;
                $additional2 = $request->file('additional2')->storeAs(
                    $destination,
                    $file_name,
                    'public'
                );
            }

            $OnliItem->additional2 = $additional2;
        }

        $OnliItem->additional3 = $request->get('additional3');
        $OnliItem->additional4 = $request->get('additional4');
        $OnliItem->additional5 = $request->get('additional5');

        $OnliItem->save();

        //actualizando landing si existe....
        AcaCourseLanding::where('course_id', $OnliItem->item_id)
                ->update([
                    'investment_section->items->0->price_now' => $OnliItem->price
                ]);

        $specifications = $request->get('specifications');

        OnliItemSpecification::where('onli_item_id', $OnliItem->id)->delete();

        if ($specifications && count($specifications) > 0) {
            foreach ($specifications as $specification) {
                OnliItemSpecification::create([
                    'onli_item_id'  => $OnliItem->id,
                    'product_id'    => $OnliItem->item_id,
                    'title'         => $specification['title'],
                    'description'   => $specification['description'],
                    'additonial'    => null
                ]);
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $message = null;
        $success = false;
        try {
            // Usamos una transacción para asegurarnos de que la operación se realice de manera segura.
            DB::beginTransaction();

            // Verificamos si existe.
            $item = OnliItem::findOrFail($id);

            // Si no hay detalles asociados, eliminamos.
            $item->delete();

            // Si todo ha sido exitoso, confirmamos la transacción.
            DB::commit();

            $message =  'Item eliminado correctamente';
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


    public function getItemCarrito(Request $request)
    {
        $ids = $request->get('ids');
        //dd($ids);
        $items = OnliItem::join('aca_courses', 'onli_items.item_id', '=', 'aca_courses.id')
        ->leftJoin('aca_teachers', 'aca_teachers.id', '=', 'aca_courses.teacher_id')
        ->leftJoin('people', 'people.id', '=', 'aca_teachers.person_id')
        // Un solo usuario y una sola landing por persona/curso. Sin estas
        // subconsultas el join repetía el ítem (dos usuarios del mismo
        // docente o varias landings) y el carrito sumaba el precio dos veces.
        ->leftJoinSub(
            DB::table('users')
                ->select('person_id', DB::raw('MIN(id) as id'))
                ->whereNotNull('person_id')
                ->groupBy('person_id'),
            'user_pick',
            'user_pick.person_id',
            '=',
            'people.id'
        )
        ->leftJoin('users', 'users.id', '=', 'user_pick.id')
        ->leftJoinSub(
            DB::table('aca_course_landings')
                ->select('course_id', DB::raw('MAX(id) as id'))
                ->groupBy('course_id'),
            'landing_pick',
            'landing_pick.course_id',
            '=',
            'aca_courses.id'
        )
        ->leftJoin('aca_course_landings', 'aca_course_landings.id', '=', 'landing_pick.id')
        ->whereIn('onli_items.id', $ids)
        ->select(
            'onli_items.id as id',
            // Curso del ítem: con él se resuelven las casillas legales por curso.
            'onli_items.item_id as item_id',
            'onli_items.name as name',
            'onli_items.image as image',
            'onli_items.price as price',
            'onli_items.category_description',
            'onli_items.additional as additional',
            'onli_items.additional1 as additional1',
            'people.names as teacher',
            'aca_teachers.id as teacher_id',
            'users.avatar as avatar',
            'onli_items.description as description',
            'aca_courses.slug as slug',
            // Fechas y sesiones del curso: el carrito muestra inicio, fin y
            // sesiones en vivo, o el resumen de clases grabadas si es asincrono.
            'aca_courses.course_day as course_day',
            'aca_courses.course_month as course_month',
            'aca_courses.course_year as course_year',
            'aca_courses.course_end_date as course_end_date',
            'aca_courses.sessions_count as sessions_count',
            'aca_courses.is_async as is_async',
            'aca_course_landings.url_slug as url_slug',
            'aca_course_landings.is_published as landing_published'
        )
        ->get();

        // Mismo criterio que la landing y la ficha de negociacion
        // (CourseSchedule): un curso asincrono no lleva fechas, se muestra
        // «Curso Asíncrono con N clases grabadas».
        $items->each(function ($item) {
            $isAsync = (bool) $item->is_async;
            $classes = $item->sessions_count !== null ? (int) $item->sessions_count : null;

            $start = null;

            if (filled($item->course_year) && filled($item->course_month) && filled($item->course_day)) {
                try {
                    $start = Carbon::createFromDate(
                        (int) $item->course_year,
                        (int) $item->course_month,
                        (int) $item->course_day
                    )->startOfDay();
                } catch (\Throwable) {
                    $start = null;
                }
            }

            $end = filled($item->course_end_date)
                ? Carbon::parse($item->course_end_date)->startOfDay()
                : null;

            $sessionsLabel = null;

            if ($isAsync) {
                $sessionsLabel = CourseSchedule::asyncLabel($classes);
            } elseif ($classes !== null) {
                $sessionsLabel = $classes === 1 ? '1 sesión en vivo' : $classes . ' sesiones en vivo';
            }

            $item->setAttribute('schedule', [
                'is_async' => $isAsync,
                'start' => $isAsync ? null : $start?->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y'),
                'end' => $isAsync ? null : $end?->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y'),
                'sessions' => $classes,
                'sessions_label' => $sessionsLabel,
            ]);
        });

        $preference_id = null;
        // Verificar si se encontró el ítem
        if (count($items) > 0) {

            // Todos los ítems del carrito son cursos (la consulta une aca_courses),
            // así que el curso de cada uno es su item_id. El carrito muestra las
            // casillas legales que al menos uno de sus cursos pide (unión) y oculta
            // las que todos sus cursos tienen apagadas, siempre bajo Textos base.
            $courseIds = $items->pluck('item_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            return response()->json([
                'items' => $items,
                'legal_checks' => \Modules\Commercial\Support\LegalChecks::options($courseIds),
                'legal_fields' => array_keys(\Modules\Commercial\Support\LegalChecks::rules($courseIds)),
            ]);
        } else {
            return response()->json(['error' => 'Ítem no encontrado'], 404);
        }
    }
}
