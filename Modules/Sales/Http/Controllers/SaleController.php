<?php

namespace Modules\Sales\Http\Controllers;

use App\Models\Company;
use App\Models\LocalSale;
use App\Models\PaymentMethod;
use App\Models\Person;
use App\Models\PettyCash;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDocument;
use App\Models\SaleProduct;
use App\Models\Serie;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use PDF;
use Illuminate\Routing\Controller;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Facades\Log;
use Modules\Sales\Support\SalesA4Template;
use Modules\Health\Entities\HealPatientCharge;
use Modules\Sales\Services\SaleStockService;
use Modules\Treasury\Services\TreasuryHooks;

class SaleController extends Controller
{
    use ValidatesRequests;

    public function __construct(
        private readonly SaleStockService $stockService
    ) {
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $sales = (new Sale())->newQuery();

        $search = request()->input('search');

        $isAdmin = Auth::user()->hasRole('admin');

        $sales = $sales->join('people', 'client_id', 'people.id')
            ->leftJoin('sale_documents', function($q) {
                $q->on('sale_documents.sale_id', 'sales.id')
                    ->where('physical','<>', 0);
            })
            ->leftJoin('series', 'sale_documents.serie_id', 'series.id')
            ->select(
                'sales.id',
                'people.full_name',
                'total',
                'advancement',
                'total_discount',
                'payments',
                DB::raw("DATE_FORMAT(sales.created_at, '%Y-%m-%d') AS fecha"),
                'sales.local_id',
                'sales.status',
                'series.description AS serie',
                'sale_documents.number',
                DB::raw("(SELECT CONCAT(invoice_serie,'-',LPAD(invoice_correlative, 8, '0')) FROM sale_documents WHERE sale_documents.sale_id=sales.id AND invoice_serie IS NOT NULL) AS name_document"),
                DB::raw("(SELECT COUNT(sale_id) FROM sale_documents WHERE sale_documents.sale_id=sales.id) AS have_document")
            )
            ->where('physical', 1)
            ->when(!$isAdmin, function ($q) use ($search) {
                return $q->where('sales.user_id', Auth::id());
            })
            ->when($search, function ($q) use ($search) {
                return $q->whereRaw('CONCAT(series.description,"-",sale_documents.number) = ?', [$search])
                    ->orWhere('people.full_name', 'like', '%' . $search . '%');
            })
            ->orderBy('sales.created_at', 'DESC')
            ->paginate(10)
            ->onEachSide(2);

        return Inertia::render('Sales::Sales/List', [
            'sales' => $sales,
            'filters' => request()->all('search'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $payments = app(\Modules\Treasury\Services\TreasuryPaymentMethodService::class)->forSales();
        $client = Person::find(1);
        $documentTypes = DB::table('identity_document_type')->get();
        $sizes = (new Product)->getUniqueSizes();

        return Inertia::render('Sales::Sales/Create', [
            'payments'      => $payments,
            'client'        => $client,
            'documentTypes' => $documentTypes,
            'sizeslist'         => $sizes
        ]);
    }



    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $this->validate(
            $request,
            [
                'total' => 'required|numeric|min:0|not_in:0',
                'payments.*.type' => 'required',
                'payments.*.amount' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
                'client.id' => 'required',
                'sale_date' => 'required'
            ],
            [
                'payments.*.type.required' => 'Seleccione un tipo de pago',
                'payments.*.amount.required' => 'Ingrese monto',
            ]
        );
        //dd($request->all());
        try {
            $res = DB::transaction(function () use ($request) {


                $local_id = Auth::user()->local_id;
                $serie = Serie::where('document_type_id', '5')
                    ->where('local_id', $local_id)
                    ->first();

                $petty_cash = PettyCash::firstOrCreate([
                    'user_id' => Auth::id(),
                    'state' => 1,
                    'local_sale_id' => $local_id
                ], [
                    'date_opening' => Carbon::now()->format('Y-m-d'),
                    'time_opening' => date('H:i:s'),
                    'income' => 0
                ]);

                $serie_id = $serie->id;

                $sale = Sale::create([
                    'sale_date' => $request->get('sale_date'),
                    'user_id' => Auth::id(),
                    'client_id' => $request->get('client')['id'],
                    'local_id' => $local_id,
                    'total' => $request->get('total'),
                    'advancement' => $request->get('total'),
                    'total_discount' => 0,
                    'payments' => json_encode($request->get('payments')),
                    'petty_cash_id' => $petty_cash->id,
                    'physical' => 1
                ]);

                $document = SaleDocument::create([
                    'sale_id'   => $sale->id,
                    'serie_id'  => $serie_id,
                    'number'    => str_pad($serie->number, 9, '0', STR_PAD_LEFT),
                    'overall_total'     => $request->get('total'),
                    'user_id'  => Auth::id(),
                    'invoice_type_doc' => '80',
                    'invoice_serie' => $serie->description,
                    'invoice_correlative' => $serie->number
                ]);

                $serie->increment('number', 1);

                $products = $request->get('products');

                foreach ($products as $produc) {
                    SaleProduct::create([
                        'sale_id' => $sale->id,
                        'product_id' => $produc['id'],
                        'product' => json_encode(Product::find($produc['id'])),
                        'saleProduct' => json_encode($produc),
                        //'size'      => $produc['size'],
                        'price' => $produc['price'],
                        'discount' => $produc['discount'],
                        'quantity' => $produc['quantity'],
                        'total' => $produc['total']
                    ]);

                    $product = Product::find($produc['id']);


                    if ($product->is_product) {
                        $this->stockService->recordOutbound(
                            $product,
                            (float) $produc['quantity'],
                            $document->id,
                            SaleDocument::class,
                            $local_id,
                            $produc['size'] ?? null
                        );
                    }
                }

                $healthChargeIds = collect($products)
                    ->pluck('health_charge_id')
                    ->filter()
                    ->unique()
                    ->values();

                if ($healthChargeIds->isNotEmpty()) {
                    // Solo cobros sin documento: evita pisar un comprobante ya
                    // emitido si el mismo cobro de Salud volviera en la venta.
                    HealPatientCharge::whereIn('id', $healthChargeIds)
                        ->whereNull('sale_document_id')
                        ->update([
                            'sale_id' => $sale->id,
                            'sale_document_id' => $document->id,
                            'status' => 'paid',
                            'billed_at' => null,
                        ]);
                }

                // Tesorería: ingresos dentro de la misma transacción de la venta
                // (un movimiento por cada pago realmente recibido).
                $this->recordTreasuryIncomes($sale);

                return $sale;
            });

            return response()->json($res);
        } catch (\Exception $e) {
            return response()->json(['message' => $e]);
        }
    }

    public function destroy(Sale $sale)
    {
        try {
            $res = DB::transaction(function () use ($sale) {

                $sale->update(['status' => false]);

                // Busca el SaleDocument asociado a la venta
                $document = SaleDocument::where('sale_id', $sale->id)->first();

                // Verifica si se encontró el documento antes de intentar actualizarlo
                if ($document) {
                    $document->update([
                        'status' => 3
                    ]);
                } else {
                    // Opcional: Manejar el caso donde no se encontró el documento
                    // Por ejemplo, loguear un error, emitir una advertencia, o lanzar una excepción.
                    // Esto es útil para depurar o entender por qué falta el documento.
                    Log::warning("No se encontró SaleDocument para la venta con ID: " . $sale->id . ". No se pudo actualizar el estado.");
                    // O si es un error crítico:
                    // throw new \Exception("SaleDocument no encontrado para la venta ID: " . $sale->id);
                }

                $products = SaleProduct::where('sale_id', $sale->id)->get();

                foreach ($products as $item) {
                    if ($document) {
                        $this->stockService->reverseSaleProductLine(
                            $item,
                            $sale->local_id,
                            $document->id,
                            SaleDocument::class
                        );
                    }
                }

                // Tesorería: anular los ingresos en la misma transacción
                TreasuryHooks::voidSaleIncomes($sale);

                return $sale;
            });

            return response()->json([
                'message' => 'Venta Anulado con éxito.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()]);
        }
    }

    public function ticketPdf($id)
    {
        $sale = Sale::with('client')->findOrFail($id);
        $document = SaleDocument::join('series', 'serie_id', 'series.id')
            ->select(
                'series.description',
                'sale_documents.created_at',
                'sale_documents.number'
            )
            ->where('sale_documents.sale_id', $sale->id)
            ->first();

        if (! $document) {
            abort(404, 'No se encontró el documento de venta.');
        }

        $local = LocalSale::find($sale->local_id);
        $products = SaleProduct::where('sale_id', $sale->id)->get();
        $company = Company::first();
        $seller = User::find($sale->user_id);
        $paymentMethods = PaymentMethod::all()->keyBy('id');
        $salePayments = json_decode($sale->payments ?? '[]', true) ?: [];

        $data = [
            'local'          => $local,
            'sale'           => $sale,
            'products'       => $products,
            'document'       => $document,
            'company'        => $company,
            'seller'         => $seller,
            'client'         => $sale->client,
            'paymentMethods' => $paymentMethods,
            'salePayments'   => $salePayments,
            'logoSrc'        => $this->ticketLogoDataUri($company),
        ];

        $itemCount = max(1, $products->count());
        $paymentCount = count($salePayments);
        $paperHeight = min(1400, max(420, 300 + ($itemCount * 40) + ($paymentCount * 24)));

        $pdf = PDF::loadView('sales::sales.ticket_pdf', $data);
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');
        $pdf->setPaper([0, 0, 226, $paperHeight], 'portrait');

        $filename = 'ticket-' . $sale->id . '.pdf';

        return $pdf->download($filename)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma'        => 'no-cache',
        ]);
    }

    /**
     * Logo embebido en base64 para evitar que DomPDF bloquee el navegador con rutas/archivos pesados.
     */
    private function ticketLogoDataUri(?Company $company): ?string
    {
        if (! $company || empty($company->logo_document)) {
            return null;
        }

        $path = $company->logo_document === '/img/logo176x32.png'
            ? public_path($company->logo_document)
            : public_path('storage' . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $company->logo_document), DIRECTORY_SEPARATOR));

        if (! is_file($path)) {
            return null;
        }

        $size = filesize($path);
        if ($size === false || $size > 512000) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    public function printA4Pdf($id)
    {
        $sale = Sale::find($id);
        $document = SaleDocument::join('series', 'serie_id', 'series.id')
            ->select(
                'series.description',
                'sale_documents.created_at',
                'sale_documents.number'
            )
            ->where('sale_documents.sale_id', $sale->id)
            ->first();
        $local = LocalSale::find($sale->local_id);
        $products = SaleProduct::where('sale_id', $sale->id)->get();
        $company = Company::first();
        $seller = User::find($sale->user_id);
        $client = Person::find($sale->client_id);

        $data = [
            'local'     => $local,
            'sale'      => $sale,
            'products'  => $products,
            'document'  => $document,
            'company'   => $company,
            'seller'    => $seller,
            'client'    => $client
        ];

        //return view('sales::sales.A4_pdf', $data);

        $file = public_path('ticket/') . $seller->id . '-A4.pdf';
        $pdf = PDF::loadView(SalesA4Template::noteSaleView(), $data);
        $pdf->setPaper('a4', 'portrait');
        $pdf->save($file);

        return response()->download($file);
    }

    public function printSalesDay($date)
    {
        $header = [
            'user_name'     => Auth::user()->name,
            'date'          => $date,
            'local_name'    => LocalSale::find(Auth::user()->local_id)->description
        ];

        $payments = PaymentMethod::all();

        $sales = SaleProduct::join('sales', 'sale_products.sale_id', 'sales.id')
            ->join('products', 'product_id', 'products.id')
            ->join('sale_documents', 'sale_documents.sale_id', 'sales.id')
            ->join('people', 'client_id', 'people.id')
            ->join('series', 'serie_id', 'series.id')
            ->join('users', 'sales.user_id', 'users.id')
            ->select(
                'sales.id',
                'products.description AS product_description',
                'products.interne',
                'series.description',
                'sale_documents.number',
                'sale_products.product',
                'sale_products.total AS product_total',
                'sales.total',
                'people.full_name',
                'sales.payments',
                'users.name AS user_name',
                DB::raw("(SELECT seller_name FROM petty_cashes WHERE petty_cashes.id=sales.petty_cash_id) AS seller_name")
            )
            ->where(function ($query) {
                if (!Auth::user()->hasRole('admin')) {
                    $query->where('sales.user_id', Auth::id());
                }
            })
            ->whereDate('sales.created_at', $date)
            ->where('sales.status', true)
            ->where('sales.local_id', Auth::user()->local_id)
            ->orderBy('sales.id')
            ->get();

        $products = SaleProduct::join('sales', 'sale_id', 'sales.id')
            ->join('products', 'product_id', 'products.id')
            ->select(
                'products.interne',
                'products.image',
                'products.description',
                'sale_products.product',
                'sale_products.price',
                'sale_products.discount',
                'sale_products.quantity',
                'sale_products.total'
            )
            ->whereDate('sales.created_at', $date)
            ->where(function ($query) {
                if (!Auth::user()->hasRole('admin')) {
                    $query->where('sales.user_id', Auth::id());
                }
            })
            ->where('sales.status', true)
            ->where('sales.local_id', Auth::user()->local_id)
            ->get();

        $status = false;
        //dd($products);
        if (count($sales) > 0) {
            $status = true;

            $file = public_path('ventas/') . 'ventas.pdf';

            $pdf = PDF::loadView('sales::sales.sale_day', [
                'header' => $header,
                'sales' => $sales,
                'payments' => $payments,
                'products' => $products
            ]);

            $pdf->setPaper('A4', 'portrait');
            $pdf->save($file);

            return response()->download($file, 'ventas_' . $date . '.pdf', [
                'Content-Type' => 'application/pdf',
            ]);
        } else {
            return response()->json([
                'status' => $status,
                'message' => 'No existen Datos'
            ]);
        }
    }

    /**
     * Tesorería: registra los ingresos de la venta según el método de pago.
     * Es best-effort: sin cuenta mapeada o con el módulo inactivo no interrumpe la venta.
     */
    private function recordTreasuryIncomes(Sale $sale): void
    {
        TreasuryHooks::recordSaleIncomes($sale);
    }
}
