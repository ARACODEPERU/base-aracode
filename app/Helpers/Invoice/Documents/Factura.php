<?php

namespace App\Helpers\Invoice\Documents;

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Invoice;
use App\Models\SaleDocument;
use App\Helpers\Invoice\Util;
use Carbon\Carbon;
use DateTime;
use App\Models\Company as MyCompany;
use App\Models\LocalSale;
use App\Models\User;
use Exception;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Detraction;
use App\Helpers\Invoice\QrCodeGenerator;
use App\Models\District;
use App\Models\Kardex;
use App\Models\KardexSize;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDocumentItem;
use App\Models\SaleProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Greenter\Model\Sale\Cuota;
use App\Helpers\Invoice\Sunat\SunatResilience;

class Factura
{
    protected $see;
    protected $util;
    protected $mycompany;

    public function __construct()
    {
        $this->util = Util::getInstance();
        $this->mycompany = MyCompany::first();
    }
    public function create($document_id)
    {
        $document = null;
        $res = null;

        try {
            $document = SaleDocument::with(['quotas' => function ($query) {
                $query->orderBy('due_date', 'asc'); // Ordena las cuotas por fecha de pago ascendente
            }])->find($document_id);

            $invoice = $this->setDocument($document);

            // Resiliencia: getSee()/send() pueden lanzar por timeout, error cURL o
            // SOAP. La capa los captura y devuelve un resultado con el mismo
            // contrato, de modo que la venta nunca se bloquea por la red.
            $resilience = app(SunatResilience::class);
            $send = $resilience->send($this->util, $invoice);
            $see = $send['see'];
            $res = $send['outcome'];
            $failure = $res->isSuccess() ? null : $resilience->describeFailure($res);

            // === DEBUG: Log detallado de respuesta SUNAT ===
            if (!$res->isSuccess()) {
                $error = $res->getError();
                Log::error('SUNAT DEBUG - Error en envio de factura:', [
                    'document_id' => $document_id,
                    'error_code' => $error ? $error->getCode() : 'N/A',
                    'error_message' => $error ? $error->getMessage() : 'N/A',
                    'is_success' => $res->isSuccess(),
                    'response_type' => get_class($res),
                ]);
            } else {
                Log::info('SUNAT DEBUG - Factura enviada exitosamente:', [
                    'document_id' => $document_id,
                    'cdr_code' => $res->getCdrResponse() ? $res->getCdrResponse()->getCode() : 'N/A',
                ]);
            }
            // === FIN DEBUG ===

            //fecha en la que se envio a sunat el documento
            $document->invoice_send_date = Carbon::now();

            if ($send['xml'] !== null) {
                $document->invoice_xml = $this->util->writeXml($invoice, $send['xml']);
            }
            $document->invoice_document_name = $invoice->getName();
            $notes = null;
            $status = null;
            $codeError = null;

            if ($res->isSuccess()) {
                // === CASO ÉXITO O RESPUESTA DE SUNAT ===
                $cdr = $res->getCdrResponse();
                $code = (int)$cdr->getCode();
                $codeError = $cdr->getCode();
                $notes = json_encode($cdr->getNotes(), JSON_UNESCAPED_UNICODE);

                if ($code === 0) {
                    $status = 'Aceptada';
                } elseif ($code === 2325) { // Ejemplo de advertencia común
                    $status = 'Observada'; // O 'Pendiente'
                } else {
                    // Otros códigos que llegan a CDR pero no son 0
                    $status = 'Rechazada';
                }

                $document->invoice_cdr = $this->util->writeCdr($invoice, $res->getCdrZip());
                $messageError = $cdr->getDescription();

            } else {
                // === CASO FALLO DE COMUNICACIÓN O ERROR DE SISTEMA ===
                $error = $res->getError();
                $codeError = $error->getCode();
                $originalMessage = $error->getMessage();
                $messageError = $originalMessage;
                $status = 'Rechazada';

                // Error 2223 - Archivo ya presentado, intentar recuperar CDR
                if ($codeError === '2223' || stripos($messageError, '2223') !== false) {
                    $ticket = $res->getTicket();
                    if (!$ticket) {
                        preg_match('/ticket[:\s]+([A-Z0-9\-]+)/i', $messageError, $matches);
                        $ticket = $matches[1] ?? null;
                    }

                    if ($ticket) {
                        try {
                            $statusResult = $see->getStatus($ticket);
                            if ($statusResult->isSuccess()) {
                                $cdr = $statusResult->getCdrResponse();
                                $codeError = $cdr->getCode();
                                $messageError = $cdr->getDescription();
                                if ((int)$cdr->getCode() === 0) {
                                    $status = 'Aceptada';
                                    $document->invoice_cdr = $this->util->writeCdr($invoice, $statusResult->getCdrZip());
                                } else {
                                    $status = 'Rechazada';
                                }
                                if ($cdr->getNotes()) {
                                    $notes = json_encode($cdr->getNotes(), JSON_UNESCAPED_UNICODE);
                                }
                            } else {
                                $status = 'Pendiente';
                                $messageError = "El archivo ya fue presentado (error {$codeError}) pero no se pudo recuperar la constancia. Ticket: {$ticket}. Detalle: {$originalMessage}";
                            }
                        } catch (\Exception $e) {
                            $status = 'Pendiente';
                            $messageError = "Error al consultar ticket recuperado (error {$codeError}): ".$e->getMessage().". Detalle SUNAT: {$originalMessage}";
                        }
                    } else {
                        $status = 'Pendiente';
                        $messageError = "El archivo ya fue presentado (error {$codeError}) pero no se pudo recuperar la constancia. Detalle: {$originalMessage}";
                    }
                }
                // Cualquier otro fallo conserva el detalle original. Si es
                // reintentable, la rama de abajo lo deja pendiente/manual.
                else {
                    $status = 'Rechazada';
                    $messageError = "Error de SUNAT (error {$codeError}). Detalle: {$originalMessage}";
                }
            }
            // Resultado no exitoso: 1033 se revisa, lo reintentable queda
            // pendiente para reenvío manual y el rechazo de negocio sale de él.
            $duplicate = false;
            $manual = false;

            if (! $res->isSuccess() && $failure !== null && $failure['kind'] === SunatResilience::KIND_DUPLICATE) {
                // 1033: SUNAT indica que el comprobante ya estaría registrado.
                // No se reenvía solo; se deja para revisar la constancia (CDR).
                $status = 'Posiblemente registrado';
                $messageError = $failure['friendly'];
                $notes = null;
                $duplicate = true;

                $resilience->markDuplicate($document, (string) $codeError);

                Log::warning('SUNAT: comprobante posiblemente ya registrado', [
                    'document_id' => $document->id,
                    'comprobante' => trim($document->invoice_serie.'-'.$document->invoice_correlative),
                    'codigo' => (string) $codeError,
                ]);
            } elseif (! $res->isSuccess() && $failure !== null && $failure['retryable']) {
                $status = 'Pendiente';
                // Se muestra el error original para que el usuario sepa qué
                // pasó. No se encola: el reenvío es manual.
                $messageError = $failure['technical'];
                $notes = null;
                $manual = true;

                $resilience->markPendingManual($document, $failure['kind'], $failure['technical']);

                Log::warning('SUNAT: comprobante pendiente para envío manual', [
                    'document_id' => $document->id,
                    'comprobante' => trim($document->invoice_serie.'-'.$document->invoice_correlative),
                    'tipo' => $document->invoice_type_doc,
                    'kind' => $failure['kind'],
                    'technical' => mb_substr((string) $failure['technical'], 0, 500),
                ]);
            } elseif (! $res->isSuccess() && $failure !== null && ! $failure['retryable'] && $status === 'Pendiente') {
                // 2223: SUNAT ya tenía el archivo, pero no se pudo recuperar la
                // constancia. Queda pendiente para revisión manual.
                $status = 'Pendiente';
                $notes = null;
                $manual = true;

                $resilience->markPendingManual($document, SunatResilience::KIND_UNKNOWN, (string) $messageError);

                Log::warning('SUNAT: comprobante pendiente para revisión manual', [
                    'document_id' => $document->id,
                    'comprobante' => trim($document->invoice_serie.'-'.$document->invoice_correlative),
                    'tipo' => $document->invoice_type_doc,
                    'technical' => mb_substr((string) $messageError, 0, 500),
                ]);
            } elseif ($res->isSuccess()) {
                // Un CDR con observaciones (2325) también es una aceptación.
                $resilience->markSent($document, $status !== 'Rechazada');
            } elseif ($failure !== null && ! $failure['retryable']) {
                // Rechazo de negocio: no se reintenta solo. Si el caso 2223
                // recuperó un CDR aceptado, se marca como aceptado.
                $resilience->markSent($document, $status === 'Aceptada');
            }

            $document->invoice_response_code = $codeError;
            $document->invoice_response_description = $messageError;
            $document->invoice_notes = $notes;
            $document->invoice_status = $status;

            $document->save();

            return array(
                'success' => $res->isSuccess(),
                'duplicate' => $duplicate,
                'manual' => $manual,
                'code' => $codeError,
                'message' => $messageError,
                'notes' => $notes,
            );
        } catch (\Throwable $e) {
            if ($document instanceof SaleDocument && (! $res || ! $res->isSuccess())) {
                return app(SunatResilience::class)->markPreparationFailure($document, $e);
            }

            return array(
                'success' => false,
                'duplicate' => false,
                'manual' => false,
                'code' => SunatResilience::CODE_CONNECTION,
                'message' => get_class($e).': '.$e->getMessage(),
                'notes' => null,
            );
        }
    }

    public function setDocument($document, $tipDet = '022', $ipMeP = '001')
    {
        $establishment = LocalSale::find($document->sale->local_id);
        $province = $establishment->district->province;

        $department = $province->department;
        $broadcast_date = new DateTime($document->invoice_broadcast_date . ' ' . Carbon::parse($document->created_at)->format('H:i:s'));
        $due_date = new DateTime($document->invoice_due_date . ' ' . Carbon::parse($document->created_at)->format('H:i:s'));
        // Cliente
        $clientCity = District::with('province.department')->where('id',$document->client_ubigeo_code)->first();

        $client = (new Client())
            ->setTipoDoc($document->client_type_doc)
            ->setNumDoc($document->client_number)
            ->setRznSocial($document->client_rzn_social);

        if($clientCity ){
            $clientAddress = (new Address())
                ->setUbigueo($document->client_ubigeo_code)
                ->setDepartamento($clientCity->province->department->name)
                ->setProvincia($clientCity->province->name)
                ->setDistrito($clientCity->name)
                ->setUrbanizacion('-')
                ->setDireccion($document->client_address);

            $client->setAddress($clientAddress);
        }

        //dd($client);
        // Emisor
        $address = (new Address())
            ->setUbigueo($establishment->ubigeo)
            ->setDepartamento($department->name)
            ->setProvincia($province->name)
            ->setDistrito($establishment->district->name)
            ->setUrbanizacion('-')
            ->setDireccion($establishment->address)
            ->setCodLocal($establishment->sunat_code); // Codigo de establecimiento asignado por SUNAT, 0000 por defecto.

        $company = (new Company())
            ->setRuc($this->mycompany->ruc)
            ->setRazonSocial($this->mycompany->business_name)
            ->setNombreComercial($this->mycompany->tradename)
            ->setEmail($this->mycompany->email)
            ->setTelephone($this->mycompany->phone)
            ->setAddress($address);

        // Venta
        $invoice = new Invoice();

        if($document->forma_pago == 'Contado'){
            $invoice->setFormaPago(new FormaPagoContado()); // FormaPago: Contado
        }else{

            $cuotasGreenter = [];
            foreach ($document->quotas as $key => $quota) {
                $dueDateStr = $quota->due_date ?? null;
                $amount = $quota->amount ?? 0.01;
                try {
                    // Paso CRÍTICO: Crea un objeto DateTime a partir de la cadena de fecha
                    $fechaPago = new DateTime($dueDateStr);

                    $cuotasGreenter[] = (new Cuota())
                        ->setMonto((float) $amount) // Asegúrate de que el monto sea float
                        ->setFechaPago($fechaPago);

                } catch (\Exception $e) {
                    continue;
                }
            }

            $invoice->setFormaPago(new FormaPagoCredito($document->invoice_mto_imp_sale ?: $document->overall_total))
                ->setCuotas($cuotasGreenter); // FormaPago: Credito
        }

        $invoice->setUblVersion($document->invoice_ubl_version)
            ->setTipoOperacion($document->invoice_type_operation)
            ->setTipoDoc($document->invoice_type_doc)
            ->setSerie($document->invoice_serie)
            ->setCorrelativo($document->invoice_correlative)
            ->setFechaEmision($broadcast_date)
            ->setFecVencimiento($due_date)
            ->setTipoMoneda($document->invoice_type_currency ?: 'PEN')
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas($document->invoice_mto_oper_taxed)
            ->setMtoIGV($document->invoice_mto_igv)
            ->setTotalImpuestos($document->invoice_total_taxes)
            ->setValorVenta($document->invoice_value_sale)
            ->setSubTotal($document->invoice_subtotal)
            ->setMtoImpVenta($document->invoice_mto_imp_sale);

        if ($document->additional_description) {
            $invoice->setObservacion($document->additional_description);
        }


        //dd($document);
        $details = $document->items;
        $items = [];
        foreach ($details as $detail) {

            $item = new SaleDetail();

            $item->setCodProducto($detail->cod_product)
                ->setUnidad($detail->unit_type)
                ->setCantidad($detail->quantity)
                ->setDescripcion($detail->decription_product)
                ->setMtoBaseIgv($detail->mto_base_igv)
                ->setPorcentajeIgv($detail->percentage_igv)
                ->setIgv($detail->igv)
                ->setTipAfeIgv($detail->type_afe_igv)
                ->setTotalImpuestos($detail->total_tax)
                ->setMtoValorVenta($detail->mto_value_sale)
                ->setMtoValorUnitario($detail->mto_value_unit)
                ->setMtoPrecioUnitario($detail->mto_price_unit);

            $productTmp = SaleProduct::where('sale_id', $document->sale_id)->where('product_id', $detail->product_id)->first();

            if ($productTmp && $productTmp->product) {
                $prodData = json_decode($productTmp->product);
                if (!empty($prodData->usine)) {
                    $item->setCodProdSunat($prodData->usine);
                }
            }

            if ($this->hasPersistedItemDiscount($detail)) {
                $item->setDescuento((float) $detail->mto_discount);
                $item->setDescuentos($this->buildDiscountCharges($detail));
            }

            array_push($items, $item);
        }

        $legend = new Legend();

        $legend->setCode($document->invoice_legend_code)
            ->setValue($document->invoice_legend_description);


        if ($document->invoice_type_operation == '1001') {
            // El porcentaje puede venir guardado en el documento; si no, 12 %.
            $percent = (float) ($document->detraccion_percent ?? 0);
            if ($percent <= 0) {
                $percent = 12;
            }
            $valuePercent = $percent / 100;
            $totalV = (float) $document->invoice_mto_imp_sale;

            // SUNAT exige el monto de la detracción siempre en soles (PEN),
            // aunque la factura esté en dólares. Se convierte con el TC guardado.
            $monedaDetraccion = strtoupper((string) ($document->invoice_type_currency ?: 'PEN'));
            if ($monedaDetraccion !== 'PEN') {
                $tipoCambio = (float) ($document->exchange_rate ?? 0);
                if ($tipoCambio > 0) {
                    $totalV *= $tipoCambio;
                }
            }

            $montoUnoRaw = $totalV * $valuePercent;
            //$detMount = round($montoUnoRaw  * 2) / 2;
            $detMount = ceil($montoUnoRaw);

            $invoice->setDetraccion(
                // MONEDA SIEMPRE EN SOLES
                (new Detraction())
                    // Carnes y despojos comestibles
                    ->setCodBienDetraccion($tipDet) // catalog. 54
                    // Deposito en cuenta
                    ->setCodMedioPago($ipMeP) // catalog. 59
                    ->setCtaBanco($this->resolveDetractionAccount($this->mycompany->withdrawal_account_number))
                    ->setPercent($percent)
                    ->setMount($detMount)
            );

            $legendDetraccion =  new Legend();

            $legendDetraccion->setCode('2006')
                ->setValue('Operación sujeta a detracción');

            $invoice->setLegends([$legend, $legendDetraccion]);
        } else {
            $invoice->setLegends([$legend]);
        }


        $invoice->setDetails($items);

        //dd($invoice);
        return $invoice;
    }

    /**
     * La cuenta de detraccion debe ser un numero valido (CCI o cuenta).
     * Si el dato trae texto (p. ej. "B.N. 00-002-235269 o CCI 0180..."), extraemos
     * el CCI para que el XML no quede con un campo invalido que SUNAT rechaza/corta.
     */
    private function resolveDetractionAccount(?string $raw): string
    {
        $raw = $raw ?: '';

        // Si hay un CCI (20 digitos), lo usamos.
        if (preg_match('/\b(\d{20})\b/', $raw, $m)) {
            return $m[1];
        }

        // Si hay una cuenta (8 a 20 digitos), quitamos separadores y usamos el primer bloque numerico.
        $digits = preg_replace('/\D/', '', $raw);
        if ($digits !== '' ) {
            return $digits;
        }

        return '0000';
    }

    public function getFacturaDomPdf($id, $format = 'A4')
    {
        try {
            $document = SaleDocument::find($id);
            $invoice = $this->setDocument($document);

            $generator = new QrCodeGenerator(300);
            $dir = public_path() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tmp_qr';

            $cadenaqr = $this->stringQr($document);

            $qr_path = $generator->generateQR($cadenaqr, $dir, $invoice->getName() . '.png', 8, 2);

            $seller = User::find($document->user_id);
            $pdf = $this->util->generatePdf($invoice, $seller, $qr_path, $format, $document->status, $document->forma_pago);

            $document->invoice_pdf = $pdf;
            $document->save();

            return array(
                'fileName' => $invoice->getName() . '.pdf',
                'filePath' => $document->invoice_pdf
            );
        } catch (Exception $e) {
            // El error va al log: imprimirlo en la respuesta volcaba la excepcion
            // completa (con su traza) y podia devolver gigabytes al navegador.
            Log::error('Factura::getFacturaDomPdf no pudo generar el PDF del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }

    public function getFacturaPdf($id)
    {
        try {
            $document = SaleDocument::find($id);
            $invoice = $this->setDocument($document);
            $seller = User::find($document->user_id);
            $pdf = $this->util->getPdf($invoice, $seller);
            $filePath = $this->util->showPdf($pdf, $invoice->getName() . '.pdf');
            $document->invoice_pdf = $filePath;
            $document->save();

            return array(
                'fileName' => $invoice->getName() . '.pdf',
                'filePath' => $filePath
            );
        } catch (Exception $e) {
            Log::error('Factura::getFacturaPdf no pudo generar el PDF del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }
    public function getFacturaXML($id)
    {
        try {
            $document = SaleDocument::find($id);

            if (! $document) {
                return null;
            }

            $this->ensureXmlFile($document);

            $name = $document->invoice_document_name
                ?: trim($document->invoice_serie.'-'.$document->invoice_correlative, '-');

            return array(
                'fileName' => $name . '.xml',
                'filePath' => $document->invoice_xml
            );
        } catch (Exception $e) {
            // Sin XML el correo sale igual, solo que sin ese adjunto: se avisa en el log.
            Log::warning('Factura::getFacturaXML no pudo firmar el XML del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }

    /**
     * Se asegura de que el XML del comprobante exista en disco. El XML se guarda
     * recién al enviar el comprobante a SUNAT; si todavía no fue enviado (o el
     * archivo ya no está en el servidor) se genera y firma ahora mismo, con el
     * mismo builder que usa el envío, sin comunicarse con SUNAT, y se registra
     * en el documento igual que hace create().
     */
    private function ensureXmlFile(SaleDocument $document): void
    {
        if ($document->invoice_xml && file_exists($document->invoice_xml)) {
            return;
        }

        try {
            $invoice = $this->setDocument($document);
            $path = $this->util->writeSignedXml($invoice);

            if ($path) {
                $document->invoice_xml = $path;
                $document->invoice_document_name = $invoice->getName();
                $document->save();
            }
        } catch (\Throwable $e) {
            // Sin XML el correo sale igual, solo que sin ese adjunto.
            Log::warning('No se pudo generar el XML de la factura '.$document->id.': '.$e->getMessage());
        }
    }
    public function getFacturaCDR($id)
    {
        try {
            $document = SaleDocument::find($id);

            return array(
                'fileName' => $document->invoice_document_name . '.zip',
                'filePath' => $document->invoice_cdr
            );
        } catch (Exception $e) {
            Log::error('Factura::getFacturaCDR no pudo leer el CDR del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }

    public function stringQr($document)
    {
        return $this->mycompany->ruc . '|' . $document->invoice_type_doc . '|' . $document->invoice_serie . '|' . $document->invoice_correlative . '|' . $document->invoice_mto_imp_sale . '|' . $document->invoice_broadcast_date . '|' . $document->client_type_doc . '|' . $document->client_number;
    }

    public function updateStockSale($id)
    {
        try {
            $stockService = app(\Modules\Sales\Services\SaleStockService::class);

            DB::transaction(function () use ($id, $stockService) {
                $document = SaleDocument::find($id);
                $sale = Sale::find($document->sale_id);
                $sale->update(['status' => false]);

                $products = SaleProduct::where('sale_id', $sale->id)->get();
                $stockService->reverseSaleProducts(
                    $products,
                    $sale->local_id,
                    $document->id,
                    SaleDocument::class
                );

                return $sale;
            });

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function hasPersistedItemDiscount(SaleDocumentItem $detail): bool
    {
        $jsonDiscounts = json_decode($detail->json_discounts ?? '[]');

        return (float) $detail->mto_discount > 0
            && is_array($jsonDiscounts)
            && count($jsonDiscounts) > 0;
    }

    /**
     * @return array<int, Charge>
     */
    private function buildDiscountCharges(SaleDocumentItem $detail): array
    {
        $jsonDiscounts = json_decode($detail->json_discounts ?? '[]');
        $charges = [];

        if (! is_array($jsonDiscounts)) {
            return $charges;
        }

        foreach ($jsonDiscounts as $k => $jsonDiscount) {
            $charges[$k] = (new Charge())
                ->setCodTipo($jsonDiscount->type)
                ->setMontoBase($jsonDiscount->base)
                ->setFactor($jsonDiscount->factor)
                ->setMonto($jsonDiscount->monto);
        }

        return $charges;
    }

}
