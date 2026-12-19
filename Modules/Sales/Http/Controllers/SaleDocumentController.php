<?php

namespace Modules\Sales\Http\Controllers;

use App\Helpers\Invoice\Documents\Boleta;
use App\Helpers\Invoice\Documents\Factura;
use App\Helpers\Invoice\Documents\NotaCredito;
use App\Helpers\Invoice\Documents\NotaDebito;
use App\Helpers\Invoice\Documents\Resumen;
use App\Helpers\NumberLetter;
use App\Models\Company;
use App\Models\District;
use App\Models\Kardex;
use App\Models\KardexSize;
use App\Models\Parameter;
use App\Models\PaymentMethod;
use App\Models\Person;
use App\Models\PettyCash;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDocument;
use App\Models\SaleDocumentItem;
use App\Models\SaleDocumentType;
use App\Models\SaleProduct;
use App\Models\Serie;
use Carbon\Carbon;
use DataTables;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Treasury\Services\TreasuryHooks;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Health\Entities\HealPatientCharge;
use Modules\Sales\Entities\SaleDocumentQuota;
use Modules\Sales\Entities\SaleSummary;
use Modules\Sales\Entities\SaleSummaryDetail;
use Modules\Sales\Services\QuickSaleItemCalculator;
use Modules\Sales\Services\SaleStockService;
use Modules\Sales\Support\ElectronicDiscountMode;

class SaleDocumentController extends Controller
{
    use ValidatesRequests;
    use \Modules\Sales\Services\Concerns\ResolvesDocumentCurrency;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    private $ubl;

    private $igv;

    private $top;

    private $icbper;

    private string $electronicDiscountMode;

    public function __construct(
        private readonly QuickSaleItemCalculator $calculator,
        private readonly SaleStockService $stockService,
        private readonly \Modules\Sales\Services\ExchangeRateService $exchangeRateService,
    ) {
        $this->ubl = Parameter::where('parameter_code', 'P000003')->value('value_default');
        $this->igv = Parameter::where('parameter_code', 'P000001')->value('value_default');
        $this->top = Parameter::where('parameter_code', 'P000002')->value('value_default');
        $this->icbper = Parameter::where('parameter_code', 'P000004')->value('value_default');
        $this->electronicDiscountMode = ElectronicDiscountMode::resolve(
            Parameter::where('parameter_code', ElectronicDiscountMode::PARAMETER_CODE)->value('value_default')
        );
    }

    public function index()
    {

        $affectations = DB::table('sunat_affectation_igv_types')->get();
        $unitTypes = DB::table('sunat_unit_types')->get();
        $operationTypes = DB::table('sunat_operation_types')->whereIn('id', ['0101', '1001'])->get();
        $creditNoteType = DB::table('sunat_note_credit_types')->get();
        $debitNoteType = DB::table('sunat_note_debit_types')->get();

        return Inertia::render('Sales::Documents/List', [
            'affectations' => $affectations,
            'unitTypes' => $unitTypes,
            'multiCurrencyEnabled' => app(\Modules\Sales\Services\ExchangeRateService::class)->isMultiCurrencyEnabled(),
            'taxes' => [
                'igv' => $this->igv,
                'icbper' => $this->icbper,
            ],
            'operationTypes' => $operationTypes,
            'creditNoteType' => $creditNoteType,
            'debitNoteType' => $debitNoteType,
        ]);
    }

    public function tableDocument()
    {
        $hasFullAccess = Auth::user()->hasAnyRole(['admin', 'Administrador', 'Contabilidad']);

        $sales = (new Sale)->newQuery()
            ->join('people', 'client_id', 'people.id')
            ->join('sale_documents', 'sale_documents.sale_id', 'sales.id')
            ->join('series', 'sale_documents.serie_id', 'series.id')
            ->select(
                'sales.id',
                'sales.client_id',
                'sale_documents.id AS document_id',
                'people.full_name',
                'sale_documents.overall_total',
                'sale_documents.invoice_status',
                'sale_documents.status',
                'series.description AS serie',
                'sale_documents.number',
                'sale_documents.invoice_correlative',
                'sale_documents.invoice_type_doc',
                'sale_documents.client_number',
                'sale_documents.client_rzn_social',
                'sale_documents.client_address',
                'sale_documents.client_ubigeo_code',
                'sale_documents.client_ubigeo_description',
                'sale_documents.client_phone',
                'sale_documents.client_email',
                'sale_documents.invoice_broadcast_date',
                'sale_documents.invoice_due_date',
                'sale_documents.invoice_response_description',
                'sale_documents.invoice_response_code',
                'sale_documents.invoice_notes',
                'sale_documents.invoice_type_operation',
                'sale_documents.invoice_type_currency',
                'sale_documents.detraccion',
                'sale_documents.detraccion_auto',
                'sale_documents.detraccion_percent',
                'sale_documents.detraccion_amount',
                'sale_documents.created_at AS created_date'
            )
            ->whereIn('series.document_type_id', [1, 2])
            ->when(!$hasFullAccess, fn($q) => $q->where('sales.user_id', Auth::id()))
            ->with(['document.items', 'document.note'])
            ->orderBy('sale_documents.created_at', 'DESC');

        return DataTables::of($sales)
            ->addColumn('created_date', fn($sale) => $sale->created_date)
            ->toJson();
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // El formulario permite cambiar entre soles y dólares: se envía el
        // catálogo con su moneda y la pantalla filtra según la elegida.
        $payments = $this->paymentMethodsForDocument(null);
        $company = Company::first();

        $healthBillingDraft = session()->pull('health_billing_draft');
        $client = !empty($healthBillingDraft['client']['id'])
            ? Person::find($healthBillingDraft['client']['id'])
            : Person::find(1);
        $unitTypes = DB::table('sunat_unit_types')->get();
        $documentTypes = DB::table('identity_document_type')->get();
        $saleDocumentTypes = DB::table('sale_document_types')->whereIn('sunat_id', ['01', '03'])->get();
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

        $company->load('district.province.department');

        // Obtener el nombre de la ciudad usando los datos relacionados
        $city = $company->district->province->department->name.'-'.$company->district->province->name.'-'.$company->district->name;
        $company->city = $city;

        return Inertia::render('Sales::Documents/Create', [
            'payments' => $payments,
            'client' => $client,
            'documentTypes' => $documentTypes,
            'saleDocumentTypes' => $saleDocumentTypes,
            'company' => $company,
            'departments' => $ubigeo,
            'unitTypes' => $unitTypes,
            'type_operation' => $this->top,
            'taxes' => [
                'igv' => $this->igv,
                'icbper' => $this->icbper,
            ],
            'electronicDiscountMode' => $this->electronicDiscountMode,
            'healthBillingDraft' => $healthBillingDraft,
            'multiCurrency' => $this->getCurrencyContext(),
            // El header muestra el botón "Cambio de moneda" con esta bandera;
            // sin ella el botón no aparecía al crear una boleta o factura.
            'multiCurrencyEnabled' => $this->exchangeRateService->isMultiCurrencyEnabled(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // /se validan los campos requeridos
        // // dd($request->all());
        $rules = [
            'serie' => 'required',
            'date_issue' => 'required',
            'date_end' => 'required',
            'sale_documenttype_id' => 'required',
            'total' => 'required|numeric|min:0|not_in:0',
            // Venta al contado: todo cobro debe declarar un medio de pago real.
            // Al crédito no se exige porque puede no haber dinero recibido aún.
            'payments' => 'array',
            'payments.*.type' => 'nullable|required_if:forma_pago,Contado|exists:payment_methods,id',
            'payments.*.amount' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
            'items.*.quantity' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
            'items.*.unit_price' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
            'items.*.total' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
            'client_id' => 'required',
            // Cuota inicial opcional de una venta al crédito: solo dinero recibido
            'initial_payment' => 'nullable|array',
            'initial_payment.*.type' => 'required_with:initial_payment|exists:payment_methods,id',
            'initial_payment.*.amount' => 'required_with:initial_payment|numeric|min:0.01',
            'initial_payment.*.reference' => 'nullable|string|max:255',
        ];

        if ($request->get('forma_pago') === 'Contado') {
            $rules['payments'] = ['required', 'array', 'min:1'];
        }

        if ($request->get('forma_pago') == 'Credito') {
            $rules['quotas.amounts'] = [
                'sometimes', // Esta regla solo se aplica si el campo 'quotas.amounts' está presente
                'required_if:forma_pago,Credito', // Requerido SI 'forma_pago' es 'Credito'
                'array', // Debe ser un array
                'min:1', // Y debe tener al menos un elemento (al menos una cuota)
            ];
        }

        $messages = [
            'items.*.quantity.required' => 'Ingrese Cantidad',
            'items.*.unit_price.required' => 'Ingrese precio',
            'items.*.unit_price.numeric' => 'Solo Numeros',
            'items.*.quantity.numeric' => 'Solo Numeros',
            'items.*.total.required' => 'Ingrese total',
            'payments.required_if' => 'Seleccione el medio de pago del cobro antes de generar el comprobante.',
            'payments.min' => 'Seleccione el medio de pago del cobro antes de generar el comprobante.',
            'payments.*.type.required_if' => 'Seleccione el medio de pago de cada cobro.',
            'payments.*.type.exists' => 'El medio de pago seleccionado no existe.',
            // --- MENSAJES PERSONALIZADOS PARA LA NUEVA REGLA ---
            'quotas.amounts.required_if' => 'Debe configurar al menos una cuota de pago para la forma de pago "Crédito".',
            'quotas.amounts.min' => 'Debe configurar al menos una cuota de pago para la forma de pago "Crédito".',
            'quotas.amounts.array' => 'Los montos de las cuotas deben ser un formato válido.', // Mensaje si no es un array
            // ----------------------------------------------------
        ];

        $this->validate(
            $request,
            $rules,
            $messages
        );

        try {
            $res = DB::transaction(function () use ($request) {

                // /si no existe una caja abierta para el usuario logueado en la tienda donde inicio session
                // /se crea una caja para poder hacer la venta

                // El controlador que invoca puede enviar el local explicito
                // (por ejemplo un usuario sin local que emite desde Comercial
                // usando el local de la serie).
                $local_id = $request->get('local_id') ?: Auth::user()->local_id;
                $petty_cash = PettyCash::firstOrCreate([
                    'user_id' => Auth::id(),
                    'state' => 1,
                    'local_sale_id' => $local_id,
                ], [
                    'date_opening' => Carbon::now()->format('Y-m-d'),
                    'time_opening' => date('H:i:s'),
                    'income' => 0,
                ]);
                // /se crea la venta
                $sale = Sale::create([
                    'sale_date' => $request->get('date_issue'),
                    'user_id' => Auth::id(),
                    'client_id' => $request->get('client_id'),
                    'local_id' => $local_id,
                    'total' => $request->get('total'),
                    'advancement' => $request->get('total'),
                    'total_discount' => $request->get('total_discount'),
                    'petty_cash_id' => $petty_cash->id,
                    'physical' => 2,
                ]);

                $forma_pago = $request->get('forma_pago');

                if ($forma_pago && $forma_pago === 'Contado') {
                    $sale->payments = json_encode($request->get('payments'));
                    $sale->save();
                }

                // /obtenemos la serie elejida para hacer la venta
                // /para traer tambien su numero correlativo

                $serie = Serie::find($request->get('serie'));

                // Moneda del comprobante: PEN por defecto; USD requiere PTM0004
                // activo y TC vigente (resuelto por el servidor).
                [$currency, $exchangeRate] = $this->resolveDocumentCurrency($request);

                // /se convierte el total de la venta a letras
                $numberletters = new NumberLetter;
                $tido = SaleDocumentType::find($request->get('sale_documenttype_id'));
                // /creamos el documento de la venta para enviar a sunat

                $typeOperation = $request->get('type_operation');
                // El umbral de S/ 700 se evalúa en soles: si el comprobante está
                // en dólares se convierte con el TC resuelto por el servidor.
                if ($this->totalInSoles((float) $request->get('total'), $exchangeRate) > 700) {
                    $typeOperation = '1001';
                }

                // Contrato y cuota de Comercial que originan el comprobante, si
                // el comprobante se emitio desde el cronograma de un contrato.
                [$commercialContractId, $commercialPaymentId] = $this->commercialOrigin($request);

                $document = SaleDocument::create([
                    'sale_id' => $sale->id,
                    'serie_id' => $request->get('serie'),
                    'number' => str_pad($serie->number, 9, '0', STR_PAD_LEFT),
                    'status' => true,
                    'client_type_doc' => $request->get('client_dti'),
                    'client_number' => $request->get('client_number'),
                    'client_rzn_social' => $request->get('client_rzn_social'),
                    'client_address' => $request->get('client_direction'),
                    'client_ubigeo_code' => $request->get('client_ubigeo'),
                    'client_ubigeo_description' => $request->get('client_ubigeo_description'),
                    'client_phone' => $request->get('client_phone'),
                    'client_email' => $request->get('client_email'),
                    'invoice_ubl_version' => $this->ubl,
                    'invoice_type_operation' => $typeOperation,
                    'invoice_type_doc' => $tido->sunat_id,
                    'invoice_serie' => $serie->description,
                    'invoice_correlative' => $serie->number,
                    'invoice_type_currency' => $currency,
                    'exchange_rate' => $exchangeRate,
                    'invoice_broadcast_date' => $request->get('date_issue'),
                    'invoice_due_date' => $request->get('date_end'),
                    'invoice_send_date' => Carbon::now()->format('Y-m-d'),
                    'invoice_legend_code' => '1000',
                    'invoice_legend_description' => $numberletters->convertToLetter($request->get('total'), $this->currencyLetterDescription($currency)),
                    'invoice_status' => 'registrado',
                    'user_id' => Auth::id(),
                    'additional_description' => $request->get('additional_description'),
                    'overall_total' => $request->get('total'),
                    // Referencia (solo para mostrar) al contrato/cuota de Comercial.
                    'commercial_contract_id' => $commercialContractId,
                    'commercial_contract_payment_id' => $commercialPaymentId,

                ]);

                // Marca la factura con su estado de detracción (12 % desde S/ 700).
                app(\Modules\Treasury\Services\TreasuryDetractionService::class)->syncDocument($document);

                // Decisión tomada al emitir: el cliente deposita la detracción
                // o la empresa la transferirá después (auto-detracción).
                if ($request->has('detraccion_auto')) {
                    $document->detraccion_auto = $request->boolean('detraccion_auto');
                    $document->save();
                }

                // /obtenemos los productos o servicios para insertar en los
                // /detalles de la venta y el documento
                $products = $request->get('items');

                // /totales de la cabecera
                $mto_oper_taxed = 0;
                $mto_igv = 0;
                $total_icbper = 0;
                $porcentage_icbper = $this->icbper;
                $total_discount = 0;
                $total = 0;

                foreach ($products as $produc) {
                    // / ahora tenemos que saber si es un producto o servicio ya existente
                    // / o si sera creado para esta venta, verificaremos esto por el id del producto
                    // / si el id es nulo quiere decir que es un producto nuevo y procedemos a crearlo
                    $product_id = null;
                    $interne = null;
                    if ($produc['id']) {
                        $product_id = $produc['id'];
                        $interne = $produc['interne'];
                    } else {
                        $length = 9; // Longitud del número aleatorio
                        $randomNumber = random_int(0, 999999999); // Genera un número aleatorio entre 0 y 999999999

                        $randomNumberPadded = str_pad($randomNumber, $length, '0', STR_PAD_LEFT);

                        $path = 'img/imagen-no-disponible.jpeg';

                        // creamos el nuevo producto o servicio
                        $new_product = Product::create([
                            'interne' => $randomNumberPadded,
                            'description' => $produc['description'],
                            'image' => $path,
                            'purchase_prices' => 0,
                            'sale_prices' => json_encode(['high' => $produc['unit_price'], 'under' => null, 'medium' => null]),
                            'stock_min' => 1,
                            'stock' => $produc['quantity'],
                            'presentations' => false,
                            'is_product' => $produc['is_product'],
                            'type_sale_affectation_id' => '10',
                            'type_purchase_affectation_id' => '10',
                            'type_unit_measure_id' => $produc['is_product'] ? $produc['unit_type'] : 'ZZ',
                            'status' => true,
                        ]);
                        $product_id = $new_product->id;
                        $interne = $randomNumberPadded;
                        // le creamos un kardex en caso de ser un producto
                        if ($produc['is_product']) {
                            Kardex::create([
                                'date_of_issue' => Carbon::now()->format('Y-m-d'),
                                'motion' => 'purchase',
                                'product_id' => $new_product->id,
                                'local_id' => Auth::user()->local_id,
                                'quantity' => $produc['quantity'],
                                'description' => 'Stock Inicial',
                            ]);
                        }
                        $item = $new_product;
                    }

                    // El frontend envía los precios en la moneda del comprobante
                    // (soles o dólares), ya convertidos en pantalla con el TC
                    // vigente. El servidor no vuelve a convertirlos.

                    $tax = $this->calculateElectronicItemTaxes($produc);
                    $quantity = $produc['quantity'];
                    $mto_base_igv = $tax['mto_base_igv'];
                    $igv = $tax['igv'];
                    $total_tax = $tax['total_tax'];
                    $icbper = $tax['icbper'];
                    $value_sale = $tax['value_sale'];
                    $value_unit = $tax['value_unit'];
                    $unit_price = $tax['unit_price'];
                    $price_sale = $tax['price_sale'];
                    $total_item = $tax['total_item'];
                    $mto_discount = $tax['mto_discount'];
                    $array_discounts = $tax['array_discounts'];
                    $porcentage_item_icbper = $tax['porcentage_item_icbper'];

                    // se inserta los datos al detalle del documento
                    SaleDocumentItem::create([
                        'document_id' => $document->id,
                        'product_id' => $product_id,
                        'cod_product' => $interne,
                        'decription_product' => $produc['description'],
                        'unit_type' => $produc['unit_type'],
                        'quantity' => $produc['quantity'],
                        'mto_base_igv' => $mto_base_igv,
                        'percentage_igv' => $this->igv,
                        'igv' => $igv,
                        'total_tax' => $total_tax,
                        'type_afe_igv' => $produc['afe_igv'],
                        'icbper' => $icbper,
                        'factor_icbper' => $porcentage_item_icbper,
                        'mto_value_sale' => $value_sale,
                        'mto_value_unit' => $value_unit,
                        'mto_price_unit' => $unit_price,
                        'price_sale' => $price_sale,
                        'mto_total' => $tax['line_total'],
                        'mto_discount' => $mto_discount ?? 0,
                        'json_discounts' => json_encode($array_discounts),
                        'entity_name_product' => Product::class,
                    ]);

                    SaleProduct::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product_id,
                        'product' => json_encode(Product::find($product_id)),
                        'saleProduct' => json_encode($produc),
                        'price' => $produc['unit_price'],
                        'discount' => $produc['discount'],
                        'quantity' => $produc['quantity'],
                        'total' => round($unit_price * $produc['quantity'], 2),
                        'entity_name_product' => Product::class,
                    ]);

                    if ($produc['is_product']) {
                        $this->stockService->recordOutboundByProductId(
                            $product_id,
                            (float) $produc['quantity'],
                            $document->id,
                            SaleDocument::class,
                            $local_id,
                            $produc['size'] ?? null
                        );
                    }
                    // fin parte de codigo actualiza el kardex

                    $mto_igv = $mto_igv + $igv; // total del igv
                    $total_icbper = $total_icbper + $icbper; // total del impuesto a la bolsa plastica
                    $mto_oper_taxed = $mto_oper_taxed + $value_sale; // total operaciones gravadas
                    $total_discount = $total_discount + $mto_discount;
                    $total = $total + $total_item; // total de la venta general
                }
                // totales de la cabesera del documento
                $total_taxes = $mto_igv + $total_icbper;
                $subtotal = $total_taxes + $mto_oper_taxed;
                // Se redondea a dos decimales (los centavos de la moneda) para
                // que el total coincida con la suma de las líneas y con el XML.
                $ttotal = round($total, 2);
                $difference = abs($ttotal - $subtotal);
                $rounding = number_format($difference, 2);

                // La operación sujeta a detracción se decide con el total en soles.
                $typeOperation = $request->get('type_operation');
                if ($this->totalInSoles($ttotal, $exchangeRate) > 700) {
                    $typeOperation = '1001';
                }

                // Obtener la forma de pago del request
                $status_pay = true;
                $initialPayments = [];

                if ($forma_pago && $forma_pago === 'Credito') {
                    $quotasData = $request->input('quotas.amounts');
                    $initialPayments = $this->normalizeInitialPayment($request->input('initial_payment', []));
                    $initialTotal = round(collect($initialPayments)->sum('amount'), 2);
                    $due_date = null;

                    if (! empty($quotasData)) {
                        // Cuota inicial + cuotas deben cubrir el total: no se
                        // registra como cobrado un importe que no cuadra.
                        $quotasTotal = round(collect($quotasData)->sum(fn ($quota) => (float) ($quota['amount'] ?? 0)), 2);

                        if ($initialTotal > 0 && abs($quotasTotal + $initialTotal - (float) $request->get('total')) > 0.01) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'initial_payment' => 'La suma de la cuota inicial y las cuotas debe ser igual al total del comprobante.',
                            ]);
                        }

                        foreach ($quotasData as $index => $quota) {
                            $saleDocumentQuota = new SaleDocumentQuota;
                            $saleDocumentQuota->sale_document_id = $document->id; // Vincular con el documento recién creado
                            $saleDocumentQuota->quota_number = $index + 1; // El índice + 1 es el número de cuota
                            $saleDocumentQuota->amount = $quota['amount'];
                            $saleDocumentQuota->due_date = $quota['dueDate'];
                            $saleDocumentQuota->balance = $quota['amount']; // Al inicio, el saldo es igual al monto de la cuota
                            $saleDocumentQuota->status = 'Pendiente'; // Estado inicial
                            $saleDocumentQuota->save();
                            $due_date = $quota['dueDate'];
                        }

                        $document->invoice_due_date = $due_date;
                    }

                    $sale->advancement = $initialTotal;
                    $sale->save();
                    $status_pay = false;
                }

                $document->invoice_mto_oper_taxed = $mto_oper_taxed;
                $document->invoice_mto_igv = $mto_igv;
                $document->invoice_icbper = $total_icbper;
                $document->invoice_total_taxes = $total_taxes;
                $document->invoice_value_sale = $mto_oper_taxed;
                $document->invoice_subtotal = $subtotal;
                $document->invoice_mto_discount = $total_discount;
                $document->invoice_rounding = $rounding;
                $document->invoice_mto_imp_sale = $ttotal;
                $document->invoice_type_operation = $typeOperation;
                $document->overall_total = $ttotal;
                $document->invoice_legend_description = $numberletters->convertToLetter($ttotal, $this->currencyLetterDescription($currency));
                $document->invoice_sunat_points = null;
                $document->invoice_status = 'Pendiente';
                $document->forma_pago = $forma_pago;
                $document->status_pay = $status_pay;

                $document->save();

                $serie->increment('number', 1);

                // Cuota inicial: solo el importe realmente recibido.
                foreach ($initialPayments as $index => $initialPayment) {
                    TreasuryHooks::recordDownPayment($document, $initialPayment, $index);
                }

                // Tesorería: ingresos del cobro al contado (en crédito el JSON
                // de pagos no representa dinero recibido).
                $this->recordTreasuryIncomes($sale);

                return $document;
            });

            $healthChargeIds = collect($request->get('items', []))
                ->pluck('health_charge_id')
                ->filter()
                ->unique()
                ->values();

            if ($healthChargeIds->isNotEmpty()) {
                // Solo cobros que todavia no tienen documento: si el mismo
                // health_charge_id llegara repetido, no se pisa el comprobante
                // ya emitido ni se duplica la facturacion de un cobro de Salud.
                HealPatientCharge::whereIn('id', $healthChargeIds)
                    ->whereNull('sale_document_id')
                    ->update([
                        'sale_id' => $res->sale_id,
                        'sale_document_id' => $res->id,
                        'status' => 'paid',
                        'billed_at' => null,
                    ]);
            }

            return response()->json($res);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
            // Devuelve una respuesta de error
        }
    }

    public function getSerieByDocumentType($id)
    {
        $local_id = Auth::user()->local_id;
        $status = false;
        $series = Serie::where('document_type_id', $id)
            ->where('local_id', $local_id)
            ->get();

        if (count($series) > 0) {
            $status = true;
        } else {
            $status = false;
        }

        return response()->json([
            'status' => $status,
            'series' => $series,
        ]);
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function calculateElectronicItemTaxes(array $product): array
    {
        return $this->calculator->calculateTaxedLine(
            $product,
            (float) $this->igv,
            (float) $this->icbper,
            $this->electronicDiscountMode
        );
    }

    public function sendSunatDocument($id, $type)
    {
        $result = [];

        switch ($type) {
            case '01':
                $factura = app(Factura::class);
                $result = $factura->create($id);
                break;
            case '03':
                $boleta = app(Boleta::class);
                $result = $boleta->create($id);
                break;
            case '07':
                $notaCredito = new NotaCredito;
                $document = SaleDocument::find($id);
                $result = $notaCredito->create($document);
                break;
            case '08':
                $notaDebito = new NotaDebito;
                $document = SaleDocument::find($id);
                $result = $notaDebito->create($document);
                break;
            case 2:
                echo 'i es igual a 2';
                break;
        }

        return response()->json([
            'success' => $result['success'],
            // 1033: el comprobante posiblemente ya está registrado.
            'duplicate' => $result['duplicate'] ?? false,
            // Fallo de SUNAT: queda pendiente y se reenvía manualmente.
            'manual' => $result['manual'] ?? false,
            'code' => $result['code'],
            'message' => $result['message'],
            'notes' => $result['notes'],
        ]);
    }

    public function updateDetailsAndHeader(Request $request)
    {
        // Los ejemplos de calculos para la version ubl 2.1 estan en una carpeta
        // en el proyecto en la direccion storage\app\public\invoice\manuales_guias_sunat
        // try {
        $res = DB::transaction(function () use ($request) {
            $document = SaleDocument::find($request->get('id'));

            // El documento conserva su moneda original; los precios llegan ya
            // en la moneda del documento (el frontend los recalcula con el TC).
            $currency = $document->invoice_type_currency;
            $exchangeRate = $document->exchange_rate !== null ? (float) $document->exchange_rate : null;

            $items = $request->get('items');
            // dd($items);
            // /totales de la cabecera
            $mto_oper_taxed = 0;
            $mto_igv = 0;
            $total_icbper = 0;
            $total_discount = 0;
            $total = 0;

            foreach ($items as $t => $item) {
                $productForTax = [
                    'unit_price' => $item['price_sale'],
                    'quantity' => $item['quantity'],
                    'discount' => $item['mto_discount'],
                    'afe_igv' => $item['type_afe_igv'],
                    'icbper' => $item['icbper'],
                ];

                $tax = $this->calculateElectronicItemTaxes($productForTax);
                $quantity = $item['quantity'];
                $mto_base_igv = $tax['mto_base_igv'];
                $igv = $tax['igv'];
                $total_tax = $tax['total_tax'];
                $icbper = $tax['icbper'];
                $value_sale = $tax['value_sale'];
                $value_unit = $tax['value_unit'];
                $unit_price = $tax['unit_price'];
                $price_sale = $tax['price_sale'];
                $total_item = $tax['total_item'];
                $mto_discount = $tax['mto_discount'];
                $array_discounts = $tax['array_discounts'];
                $porcentage_item_icbper = $tax['porcentage_item_icbper'];

                // se inserta los datos al detalle del documento
                SaleDocumentItem::where('id', $item['id'])->update([
                    'decription_product' => $item['decription_product'] ?? 'No Especificado',
                    'unit_type' => $item['unit_type'],
                    'quantity' => $quantity,
                    'mto_base_igv' => $mto_base_igv,
                    'percentage_igv' => $this->igv,
                    'igv' => $igv,
                    'total_tax' => $total_tax,
                    'type_afe_igv' => $item['type_afe_igv'],
                    'icbper' => $icbper,
                    'factor_icbper' => $porcentage_item_icbper,
                    'mto_value_sale' => $value_sale,
                    'mto_value_unit' => $value_unit,
                    'mto_price_unit' => $unit_price,
                    'price_sale' => $price_sale,
                    'mto_total' => $tax['line_total'],
                    'mto_discount' => $mto_discount ?? 0,
                    'json_discounts' => json_encode($array_discounts),
                ]);
                // toda esta parte de codigo actualiza el kardex
                $product = Product::find($item['product_id']);

                if ($item['quantity'] > 0) {
                    if ($product && $product->is_product) {
                        $k = Kardex::where('document_id', $document->id)
                            ->where('document_entity', SaleDocument::class)
                            ->first();

                        $quantity_old = $k->quantity;
                        $product->increment('stock', $quantity_old);
                        $k->update(['quantity' => $item['quantity'] * (-1)]);

                        if ($product->presentations) {
                            KardexSize::where('kardex_id', $k->id)->update([
                                'quantity' => $item['quantity'] * (-1),
                            ]);
                            $tallas = $product->sizes;
                            $n_tallas = [];
                            foreach (json_decode($tallas, true) as $k => $talla) {
                                if ($talla['size'] == $product->size) {
                                    $n_tallas[$k] = [
                                        'size' => $talla['size'],
                                        'quantity' => ($talla['quantity'] + $quantity_old),
                                    ];
                                } else {
                                    $n_tallas[$k] = [
                                        'size' => $talla['size'],
                                        'quantity' => $talla['quantity'],
                                    ];
                                }
                            }
                            foreach (json_decode($tallas, true) as $k => $talla) {
                                if ($talla['size'] == $product->size) {
                                    $n_tallas[$k] = [
                                        'size' => $talla['size'],
                                        'quantity' => ($talla['quantity'] - $item['quantity']),
                                    ];
                                } else {
                                    $n_tallas[$k] = [
                                        'size' => $talla['size'],
                                        'quantity' => $talla['quantity'],
                                    ];
                                }
                            }
                            $product->update([
                                'sizes' => json_encode($n_tallas),
                            ]);
                        }
                        $product->decrement('stock', $item['quantity']);
                    }
                }
                // fin parte de codigo actualiza el kardex

                $mto_igv = $mto_igv + $igv; // total del igv
                $total_icbper = $total_icbper + $icbper; // total del impuesto a la bolsa plastica
                $mto_oper_taxed = $mto_oper_taxed + $value_sale; // total operaciones gravadas
                $total_discount = $total_discount + $mto_discount;
                $total = $total + $total_item; // total de la venta general
            }
            // totales de la cabesera del documento
            $total_taxes = $mto_igv + $total_icbper;
            $subtotal = $total_taxes + $mto_oper_taxed;
            // Total con dos decimales para que cuadre con las líneas y el XML.
            $ttotal = round($total, 2);
            $difference = abs($ttotal - $subtotal);
            $rounding = number_format($difference, 2);

            $numberletters = new NumberLetter;

            $document->update([
                'invoice_mto_oper_taxed' => $mto_oper_taxed,
                'invoice_mto_igv' => $mto_igv,
                'invoice_icbper' => $total_icbper,
                'invoice_total_taxes' => $total_taxes,
                'invoice_value_sale' => $mto_oper_taxed,
                'invoice_subtotal' => $subtotal,
                'invoice_mto_discount' => $total_discount,
                'invoice_rounding' => $rounding,
                'invoice_mto_imp_sale' => $ttotal,
                'overall_total' => $ttotal,
                'invoice_sunat_points' => null,
                'invoice_status' => 'Pendiente',
                'invoice_legend_description' => $numberletters->convertToLetter($ttotal, $this->currencyLetterDescription($currency ?? 'PEN')),
            ]);

            Sale::where('id', $document->sale_id)->update([
                'total' => $ttotal,
                'advancement' => $ttotal,
            ]);

            return $document->id;
        });

        return response()->json(['success' => true, 'message' => 'Se modificó los detalles correctamente']);
        // } catch (\Exception $e) {
        //     return response()->json(['success' => false, 'message' => $e->getMessage()]);
        // }
    }

    public function printDocument($id, $type, $file, $format = 'A4')
    {

        $res = [];
        $content_type = null;
        switch ($type) {
            case '01':
                $factura = new Factura;
                if ($file == 'PDF') {
                    $res = $factura->getFacturaDomPdf($id, $format);
                    $content_type = 'application/pdf';
                } elseif ($file == 'XML') {
                    $content_type = 'application/xml';
                    $res = $factura->getFacturaXML($id);
                } else {
                    $content_type = 'application/zip';
                    $res = $factura->getFacturaCDR($id);
                }

                break;
            case '03':
                $boleta = new Boleta;
                if ($file == 'PDF') {
                    $content_type = 'application/pdf';
                    $res = $boleta->getBoletatDomPdf($id, $format);
                } elseif ($file == 'XML') {
                    $content_type = 'application/xml';
                    $res = $boleta->getBoletaXML($id);
                } else {
                    $content_type = 'application/zip';
                    $res = $boleta->getBoletaCDR($id);
                }

                break;
            case '07':
                $notaCredito = new NotaCredito;
                if ($file == 'PDF') {
                    $content_type = 'application/pdf';

                    $res = $notaCredito->getNotaCreditoPdf($id, $format);
                } elseif ($file == 'XML') {
                    $content_type = 'application/xml';
                    $res = $notaCredito->getNotaCreditoXML($id);
                } else {
                    $content_type = 'application/zip';
                    $res = $notaCredito->getNotaCreditoCDR($id);
                }

                break;
            case '08':
                $notaDebito = new NotaDebito;
                if ($file == 'PDF') {
                    $content_type = 'application/pdf';
                    $res = $notaDebito->getNotaDebitoPdf($id, $format);
                } elseif ($file == 'XML') {
                    $content_type = 'application/xml';
                    $res = $notaDebito->getNotaDebitoXML($id);
                } else {
                    $content_type = 'application/zip';
                    $res = $notaDebito->getNotaDebitoCDR($id);
                }

                break;
            case 2:
                echo 'i es igual a 2';
                break;
        }

        // return response()->file($res['filePath'], ['content-type' => 'application/pdf']);
        return response()->download($res['filePath'], $res['fileName'], ['content-type' => $content_type]);
    }

    /**
     * Medios de pago que se ofrecen en factura/boleta. Con Tesorería activa
     * solo se muestran los métodos vinculados a cuentas activas de Tesorería;
     * si está desactivada se mantiene el filtro anterior (MercadoPago,
     * efectivo, billeteras y cuentas bancarias existentes).
     * Los datos históricos no se borran; solo se filtra el selector.
     */
    private function paymentMethodsForDocument(?string $currency = 'PEN')
    {
        return app(\Modules\Treasury\Services\TreasuryPaymentMethodService::class)->forSales(function () {
            // Nombres de billeteras registradas (Yape, Plin, MercadoPago...) en minúsculas
            $nombresBilleteras = \App\Models\CompanyBilletera::query()
                ->with('billetera')
                ->get()
                ->flatMap(fn ($cb) => [
                    mb_strtolower(trim((string) $cb->billetera?->short_name)),
                    mb_strtolower(trim((string) $cb->billetera?->full_name)),
                ])
                ->filter()
                ->unique()
                ->values()
                ->all();

            return PaymentMethod::all()->filter(function (PaymentMethod $method) use ($nombresBilleteras) {
                $descripcion = mb_strtolower(trim((string) $method->description));

                // Efectivo y MercadoPago siempre se ofrecen
                if ($descripcion === 'efectivo' || $descripcion === 'mercadopago') {
                    return true;
                }

                // Cuenta bancaria existente vinculada al método
                if (filled($method->bank_account_id)) {
                    return true;
                }

                // Billetera digital existente (coincidencia por nombre)
                return in_array($descripcion, $nombresBilleteras, true);
            })->values();
        }, $currency);
    }

    public function createFromFicket($id)
    {
        $payments = $this->paymentMethodsForDocument();
        $company = Company::first();
        $sale = Sale::with('saleProduct')
            ->where('id', $id)->first();

        $client = Person::find($sale->client_id);
        $unitTypes = DB::table('sunat_unit_types')->get();
        $documentTypes = DB::table('identity_document_type')->get();
        $saleDocumentTypes = DB::table('sale_document_types')->whereIn('sunat_id', ['01', '03'])->get();
        $ubigeo = District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                'districts.name AS district_name',
                'provinces.name AS province_name',
                'departments.name AS department_name'
            )
            ->get();

        $company->load('district.province.department');

        // Obtener el nombre de la ciudad usando los datos relacionados
        $city = $company->district->province->department->name.'-'.$company->district->province->name.'-'.$company->district->name;
        $company->city = $city;
        if ($client->ubigeo) {
            $clientCity = $client->district->province->department->name.'-'.$client->district->province->name.'-'.$client->district->name;
            $client->city = $clientCity;
        } else {
            $client->city = $city;
        }

        return Inertia::render('Sales::Documents/CreateFromTicket', [
            'payments' => $payments,
            'client' => $client,
            'documentTypes' => $documentTypes,
            'saleDocumentTypes' => $saleDocumentTypes,
            'company' => $company,
            'departments' => $ubigeo,
            'unitTypes' => $unitTypes,
            'type_operation' => $this->top,
            'sale' => $sale,
            'taxes' => [
                'igv' => $this->igv,
                'icbper' => $this->icbper,
            ],
            'electronicDiscountMode' => $this->electronicDiscountMode,
            'multiCurrencyEnabled' => $this->exchangeRateService->isMultiCurrencyEnabled(),
        ]);
    }

    public function updateHead(Request $request)
    {
        $this->validate($request, [
            'client_number' => 'required',
            'client_rzn_social' => 'required',
            'client_address' => 'required',
            'client_ubigeo_code' => 'required',
            'invoice_broadcast_date' => 'required',
            'invoice_due_date' => 'required',
            'type_operation' => 'required',
        ]);
        // dd($request->get('invoice_status'));
        $document = SaleDocument::findOrFail($request->get('id'));

        $document->update([
                'invoice_type_operation' => $request->get('type_operation'),
                'client_number' => $request->get('client_number'),
                'client_rzn_social' => $request->get('client_rzn_social'),
                'client_address' => $request->get('client_address'),
                'client_phone' => $request->get('client_phone'),
                'client_email' => $request->get('client_email'),
                'client_ubigeo_code' => $request->get('client_ubigeo_code'),
                'client_ubigeo_description' => $request->get('client_ubigeo_description'),
                'invoice_broadcast_date' => $request->get('invoice_broadcast_date'),
                'invoice_due_date' => $request->get('invoice_due_date'),
                'invoice_status' => $request->get('invoice_status'),
            ]);

        // Detracción: el usuario puede aceptarla, cambiar el % o activar la
        // auto-detracción (cobrar todo y trasladar el importe).
        if (\Illuminate\Support\Facades\Schema::hasColumn('sale_documents', 'detraccion')) {
            if ($request->boolean('detraccion')) {
                $document->detraccion_auto = $request->boolean('detraccion_auto');
                if ($request->filled('detraccion_percent')) {
                    $document->detraccion_percent = (float) $request->get('detraccion_percent');
                }
                $document->save();
                app(\Modules\Treasury\Services\TreasuryDetractionService::class)->syncDocument($document, true);
            } else {
                $document->forceFill([
                    'detraccion' => false,
                    'detraccion_auto' => false,
                    'detraccion_percent' => null,
                    // La columna es NOT NULL con default 0; null provoca un 500.
                    'detraccion_amount' => 0,
                ])->save();
            }
        }

        // Person::find($request->get('client_id'))
        //     ->update([
        //         'full_name' => $request->get('client_rzn_social'),
        //         'number'    => $request->get('client_number'),
        //         'telephone' => $request->get('client_phone'),
        //         'email'     => $request->get('client_email'),
        //         'address'   => $request->get('client_address'),
        //         'ubigeo'    => $request->get('client_ubigeo_code')
        //     ]);
    }

    public function storeFromTicket(Request $request)
    {
        // /se validan los campos requeridos
        $this->validate(
            $request,
            [
                'serie' => 'required',
                'date_issue' => 'required',
                'date_end' => 'required',
                'sale_documenttype_id' => 'required',
                'total' => 'required|numeric|min:0|not_in:0',
                'payments.*.type' => 'required',
                'payments.*.amount' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
                'items.*.quantity' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
                'items.*.unit_price' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
                'items.*.total' => 'required|numeric|min:0|not_in:0|regex:/^[\d]{0,11}(\.[\d]{1,2})?$/',
                'client_id' => 'required',
            ],
            [
                'items.*.quantity.required' => 'Ingrese Cantidad',
                'items.*.unit_price.required' => 'Ingrese precio',
                'items.*.unit_price.numeric' => 'Solo Numeros',
                'items.*.quantity.numeric' => 'Solo Numeros',
                'items.*.total.required' => 'Ingrese total',
            ]
        );

        try {
            $res = DB::transaction(function () use ($request) {

                $sale_id = $request->get('sale_id');

                // /si no existe una caja abierta para el usuario logueado en la tienda donde inicio session
                // /se crea una caja para poder hacer la venta

                // El controlador que invoca puede enviar el local explicito
                // (por ejemplo un usuario sin local que emite desde Comercial
                // usando el local de la serie).
                $local_id = $request->get('local_id') ?: Auth::user()->local_id;
                $petty_cash = PettyCash::firstOrCreate([
                    'user_id' => Auth::id(),
                    'state' => 1,
                    'local_sale_id' => $local_id,
                ], [
                    'date_opening' => Carbon::now()->format('Y-m-d'),
                    'time_opening' => date('H:i:s'),
                    'income' => 0,
                ]);
                // /se crea la venta
                $sale = Sale::find($sale_id);
                $sale->update([
                    'status' => 9,
                ]);
                SaleDocument::where('sale_id', $sale_id)->update([
                    'status' => 9,
                ]);

                // /obtenemos la serie elejida para hacer la venta
                // /para traer tambien su numero correlativo

                $serie = Serie::find($request->get('serie'));

                // Moneda del comprobante (mismo criterio que el flujo principal)
                [$currency, $exchangeRate] = $this->resolveDocumentCurrency($request);

                // /se convierte el total de la venta a letras
                $numberletters = new NumberLetter;
                $tido = SaleDocumentType::find($request->get('sale_documenttype_id'));
                // /creamos el documento de la venta para enviar a sunat
                $document = SaleDocument::create([
                    'sale_id' => $sale->id,
                    'serie_id' => $request->get('serie'),
                    'number' => str_pad($serie->number, 9, '0', STR_PAD_LEFT),
                    'status' => true,
                    'client_type_doc' => $request->get('client_dti'),
                    'client_number' => $request->get('client_number'),
                    'client_rzn_social' => $request->get('client_rzn_social'),
                    'client_address' => $request->get('client_direction'),
                    'client_ubigeo_code' => $request->get('client_ubigeo'),
                    'client_ubigeo_description' => $request->get('client_ubigeo_description'),
                    'client_phone' => $request->get('client_phone'),
                    'client_email' => $request->get('client_email'),
                    'invoice_ubl_version' => $this->ubl,
                    'invoice_type_operation' => $request->get('type_operation'),
                    'invoice_type_doc' => $tido->sunat_id,
                    'invoice_serie' => $serie->description,
                    'invoice_correlative' => $serie->number,
                    'invoice_type_currency' => $currency,
                    'exchange_rate' => $exchangeRate,
                    'invoice_broadcast_date' => $request->get('date_issue'),
                    'invoice_due_date' => $request->get('date_end'),
                    'invoice_send_date' => Carbon::now()->format('Y-m-d'),
                    'invoice_legend_code' => '1000',
                    'invoice_legend_description' => $numberletters->convertToLetter($request->get('total'), $this->currencyLetterDescription($currency)),
                    'invoice_status' => 'registrado',
                    'additional_description' => $request->get('additional_description'),
                    'overall_total' => $request->get('total'),
                ]);

                // /obtenemos los productos o servicios para insertar en los
                // /detalles de la venta y el documento
                $products = $request->get('items');

                // /totales de la cabecera
                $mto_oper_taxed = 0;
                $mto_igv = 0;
                $total_icbper = 0;
                $porcentage_icbper = 0.20;
                $total_discount = 0;
                $total = 0;

                foreach ($products as $produc) {

                    $product_id = $produc['id'];
                    $interne = $produc['interne'];

                    // El frontend envía los precios en la moneda del comprobante
                    // (soles o dólares), ya convertidos en pantalla con el TC
                    // vigente. El servidor no vuelve a convertirlos.

                    $tax = $this->calculateElectronicItemTaxes($produc);
                    $quantity = $produc['quantity'];
                    $mto_base_igv = $tax['mto_base_igv'];
                    $igv = $tax['igv'];
                    $total_tax = $tax['total_tax'];
                    $icbper = $tax['icbper'];
                    $value_sale = $tax['value_sale'];
                    $value_unit = $tax['value_unit'];
                    $unit_price = $tax['unit_price'];
                    $price_sale = $tax['price_sale'];
                    $total_item = $tax['total_item'];
                    $mto_discount = $tax['mto_discount'];
                    $array_discounts = $tax['array_discounts'];
                    $porcentage_item_icbper = $tax['porcentage_item_icbper'];

                    // se inserta los datos al detalle del documento
                    SaleDocumentItem::create([
                        'document_id' => $document->id,
                        'product_id' => $product_id,
                        'cod_product' => $interne,
                        'decription_product' => $produc['description'],
                        'unit_type' => $produc['unit_type'],
                        'quantity' => $produc['quantity'],
                        'mto_base_igv' => $mto_base_igv,
                        'percentage_igv' => $this->igv,
                        'igv' => $igv,
                        'total_tax' => $total_tax,
                        'type_afe_igv' => $produc['afe_igv'],
                        'icbper' => $icbper,
                        'factor_icbper' => $porcentage_item_icbper,
                        'mto_value_sale' => $value_sale,
                        'mto_value_unit' => $value_unit,
                        'mto_price_unit' => $unit_price,
                        'price_sale' => $price_sale,
                        'mto_total' => $tax['line_total'],
                        'mto_discount' => $mto_discount ?? 0,
                        'json_discounts' => json_encode($array_discounts),

                    ]);

                    $mto_igv = $mto_igv + $igv; // total del igv
                    $total_icbper = $total_icbper + $icbper; // total del impuesto a la bolsa plastica
                    $mto_oper_taxed = $mto_oper_taxed + $value_sale; // total operaciones gravadas
                    $total_discount = $total_discount + $mto_discount;
                    $total = $total + $total_item; // total de la venta general
                }
                // totales de la cabesera del documento
                $total_taxes = $mto_igv + $total_icbper;
                $subtotal = $total_taxes + $mto_oper_taxed;
                // Total con dos decimales para que cuadre con las líneas y el XML.
                $ttotal = round($total, 2);
                $difference = abs($ttotal - $subtotal);
                $rounding = number_format($difference, 2);

                // La operación sujeta a detracción se decide con el total en soles.
                $typeOperation = $request->get('type_operation');
                if ($this->totalInSoles($ttotal, $exchangeRate) > 700) {
                    $typeOperation = '1001';
                }

                $document->update([
                    'invoice_mto_oper_taxed' => $mto_oper_taxed,
                    'invoice_mto_igv' => $mto_igv,
                    'invoice_icbper' => $total_icbper,
                    'invoice_total_taxes' => $total_taxes,
                    'invoice_value_sale' => $mto_oper_taxed,
                    'invoice_subtotal' => $subtotal,
                    'invoice_mto_discount' => $total_discount,
                    'invoice_rounding' => $rounding,
                    'invoice_mto_imp_sale' => $ttotal,
                    'invoice_type_operation' => $typeOperation,
                    'overall_total' => $ttotal,
                    'invoice_sunat_points' => null,
                    'invoice_status' => 'Pendiente',
                    'invoice_legend_description' => $numberletters->convertToLetter($ttotal, $this->currencyLetterDescription($currency)),
                ]);

                $sale->update([
                    'total' => $ttotal,
                    'advancement' => $ttotal,
                    'total_discount' => $request->get('total_discount'),
                    'petty_cash_id' => $petty_cash->id,
                ]);

                $serie->increment('number', 1);

                return $document;
            });

            return response()->json($res);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()]);
        }
    }

    public function cancelDocument(Request $request)
    {
        $type = $request->get('type');
        $document = SaleDocument::find($request->get('id'));

        $res = [];

        if ($type == '03') {
            // dd($document);
            $document->status = 3;
            $document->reason_cancellation = $request->get('reason');

            // Verificar si la boleta fue informada como "alta" (estado 1) y aceptada por SUNAT.
            // Si nunca llegó a SUNAT, no debe intentarse anular electrónicamente (SUNAT responde 2663).
            $informedAsAlta = SaleSummaryDetail::where('document_id', $document->id)
                ->where('status', 1)
                ->whereHas('summary', fn ($q) => $q->where('status', 'Aceptado'))
                ->exists();

            if (! $informedAsAlta) {
                $document->invoice_status = 'Anulada';
                $document->save();

                // Tesorería: la boleta anulada deja de ser un ingreso.
                TreasuryHooks::voidDocumentIncomes(
                    $document,
                    $request->get('reason'),
                    'Anulación local (boleta no informada a SUNAT)'
                );

                $boleta = new Boleta;
                $boleta->updateStockSale($document->id);

                return response()->json([
                    'success' => true,
                    'message' => 'La boleta no fue informada a SUNAT (no existe en sus registros). Se anuló localmente sin conformidad SUNAT.',
                ]);
            }

            $document->invoice_status = 'Enviada Por Anular';
            $document->save();

            // Tesorería: el comprobante marcado para anulación deja de sumar.
            TreasuryHooks::voidDocumentIncomes(
                $document,
                $request->get('reason'),
                'Anulación por resumen diario'
            );

            $res = $this->createSumamry($document);
            $boleta = new Boleta;
            $boleta->updateStockSale($document->id);
        }

        return response()->json($res);
    }

    public function createSumamry($document)
    {

        $generation_date = $document->invoice_broadcast_date;

        try {
            $res = DB::transaction(function () use ($document, $generation_date) {

                $summary = SaleSummary::create([
                    'generation_date' => $generation_date.' '.Carbon::parse($document->created_at)->format('H:i:s'),
                    'summary_date' => Carbon::now()->format('Y-m-d H:i:s'),
                    'status' => 'registrado',
                    'reason' => $document->reason_cancellation,
                    'user_id' => Auth::id(),
                ]);

                SaleSummaryDetail::create([
                    'document_id' => $document->id,
                    'summary_id' => $summary->id,
                    'model_name' => SaleDocument::class,
                    'invoice_type_doc' => $document->invoice_type_doc,
                    'invoice_serie' => $document->invoice_serie,
                    'invoice_document_name' => $document->invoice_serie.'-'.$document->number,
                    'invoice_correlative' => $document->invoice_correlative,
                    'status' => $document->status,
                    'total' => $document->invoice_mto_imp_sale,
                ]);

                $factura = new Resumen;
                $result = $factura->create($summary, [$document]);

                return [
                    'success' => $result['success'],
                    'code' => $result['code'],
                    'message' => $result['message'],
                    'notes' => $result['notes'],
                ];
            });

            return $res;
        } catch (\Exception $e) {
            return ['message' => $e->getMessage()];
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

    /**
     * Contrato y cuota de Comercial que originan el comprobante.
     *
     * El cronograma de un contrato envia la cuota (commercial_payment_id) al
     * emitir su factura o boleta; el comprobante que agrupa cuotas de un solo
     * contrato envia su id. Son solo referencias para mostrar el origen del
     * cobro en Tesorería.
     *
     * @return array{0: ?int, 1: ?int}
     */
    private function commercialOrigin(Request $request): array
    {
        $paymentClass = \Modules\Commercial\Entities\CommercialContractPayment::class;
        $contractId = $request->get('commercial_contract_id');
        $paymentId = $request->get('commercial_payment_id');

        if (! class_exists($paymentClass)) {
            return [null, null];
        }

        $payment = $paymentId ? $paymentClass::find((int) $paymentId) : null;

        return [
            $contractId ? (int) $contractId : ($payment?->contract_id ? (int) $payment->contract_id : null),
            $payment?->id ? (int) $payment->id : null,
        ];
    }

    /**
     * Normaliza la cuota inicial recibida ({type, amount, reference}).
     *
     * @return array<int, array{type: int, amount: float, reference: ?string}>
     */
    private function normalizeInitialPayment(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        return collect($input)
            ->filter(fn ($payment) => is_array($payment) && isset($payment['amount'], $payment['type']))
            ->map(fn ($payment) => [
                'type' => (int) $payment['type'],
                'amount' => round((float) $payment['amount'], 2),
                'reference' => $payment['reference'] ?? null,
            ])
            ->filter(fn ($payment) => $payment['amount'] > 0)
            ->values()
            ->all();
    }
}
