<?php

namespace App\Helpers\Invoice\Documents;

use App\Helpers\Invoice\Sunat\SunatResilience;

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Invoice;
use App\Models\SaleDocument;
use App\Helpers\Invoice\Util;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\Detraction;
use Carbon\Carbon;
use DateTime;
use App\Models\Company as MyCompany;
use App\Models\User;
use Exception;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\Charge;
use App\Helpers\Invoice\QrCodeGenerator;
use App\Models\Kardex;
use App\Models\KardexSize;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDocumentItem;
use App\Models\SaleProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
class Boleta
{
    protected $see;
    protected $util;
    protected $mycompany;

    /** @var \App\Helpers\Invoice\Sunat\SunatSendOutcome|null */
    private $lastOutcome = null;

    public function __construct()
    {
        $this->util = Util::getInstance();
        $this->mycompany = MyCompany::first();
    }

    public function create($document_id)
    {
        $this->lastOutcome = null;
        $document = SaleDocument::find($document_id);

        if (! $document instanceof SaleDocument) {
            return [
                'success' => false,
                'duplicate' => false,
                'manual' => false,
                'code' => SunatResilience::CODE_CONNECTION,
                'message' => 'No se encontró el comprobante solicitado.',
                'notes' => null,
            ];
        }

        try {
            return $this->sendDocument($document);
        } catch (\Throwable $e) {
            if (! $this->lastOutcome || ! $this->lastOutcome->isSuccess()) {
                return app(SunatResilience::class)->markPreparationFailure($document, $e);
            }

            return [
                'success' => false,
                'duplicate' => false,
                'manual' => false,
                'code' => SunatResilience::CODE_CONNECTION,
                'message' => get_class($e).': '.$e->getMessage(),
                'notes' => null,
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sendDocument(SaleDocument $document): array
    {
        $invoice = $this->setDocument($document);

        // Resiliencia: nunca se propaga una excepción de red a la caja.
        $resilience = app(SunatResilience::class);
        $send = $resilience->send($this->util, $invoice);
        $res = $send['outcome'];
        $this->lastOutcome = $res;
        $failure = $res->isSuccess() ? null : $resilience->describeFailure($res);

        //fecha en la que se envio a sunat el documento
        $document->invoice_send_date = Carbon::now();

        if ($send['xml'] !== null) {
            $document->invoice_xml = $this->util->writeXml($invoice, $send['xml']);
        }
        $document->invoice_document_name = $invoice->getName();

        $notes = null;
        $status = null;
        if ($res->isSuccess()) {
            $cdr = $res->getCdrResponse();
            $codeError = $cdr->getCode();
            $messageError = $cdr->getDescription();
            $notes = json_encode($cdr->getNotes(), JSON_UNESCAPED_UNICODE);
            if ($cdr->getCode() == 0) {
                $status = 'Aceptada';
            } elseif ($cdr->getCode() == 2325) {
                $status = 'Pendiente';
            } else {
                $status = 'Rechazada';
            }
            $document->invoice_cdr = $this->util->writeCdr($invoice, $res->getCdrZip());
        } else {
            $error = $res->getError();
            $codeError = $error->getCode();
            $messageError = $error->getMessage();
            $status = 'Rechazada';
            //return array('success' => $res->isSuccess(), 'details' => $this->util->getErrorResponse($res->getError()));

        }
        // Resultado no exitoso: 1033 se revisa, lo reintentable queda
        // pendiente para reenvío manual y el rechazo de negocio sale de él.
        $duplicate = false;
        $manual = false;

        if (! $res->isSuccess() && $failure !== null && $failure['kind'] === SunatResilience::KIND_DUPLICATE) {
            // 1033: el comprobante posiblemente ya está registrado. No se
            // reenvía automáticamente; queda para revisar la constancia.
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
            // Se muestra el error original; no se encola, el reenvío es manual.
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
        } elseif ($res->isSuccess()) {
            // Un CDR con observaciones (2325) también es una aceptación.
            $resilience->markSent($document, $status !== 'Rechazada');
        } elseif ($failure !== null && ! $failure['retryable']) {
            // Rechazo de negocio: no se reintenta solo y sale de la cola.
            $resilience->markSent($document, false);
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
    }

    public function setDocument($document, $tipDet = '022', $ipMeP = '001')
    {
        $broadcast_date = new DateTime($document->invoice_broadcast_date . ' ' . Carbon::parse($document->created_at)->format('H:i:s'));

        $client = new Client();
        $client->setTipoDoc($document->client_type_doc)
            ->setNumDoc($document->client_number)
            ->setRznSocial($document->client_rzn_social);

        $company = new Company();

        $province = $this->mycompany->district->province;
        $department = $province->department;

        $company->setRuc($this->mycompany->ruc)
            ->setRazonSocial($this->mycompany->business_name)
            ->setNombreComercial($this->mycompany->tradename)
            ->setEmail($this->mycompany->email)
            ->setTelephone($this->mycompany->phone)
            ->setAddress((new Address())
                ->setUbigueo($this->mycompany->ubigeo)
                ->setDepartamento($department->name)
                ->setProvincia($province->name)
                ->setDistrito($this->mycompany->district->name)
                ->setUrbanizacion('-')
                ->setDireccion($this->mycompany->fiscal_address));

        $invoice = new Invoice();

        if($document->forma_pago == 'Contado'){
            $invoice->setFormaPago(new FormaPagoContado()); // FormaPago: Contado
        }else{
            $invoice->setFormaPago(new FormaPagoCredito($document->invoice_mto_imp_sale ?: $document->overall_total)); // FormaPago: Credito
        }

        $invoice->setUblVersion($document->invoice_ubl_version)
            ->setTipoOperacion($document->invoice_type_operation)
            ->setTipoDoc($document->invoice_type_doc)
            ->setSerie($document->invoice_serie)
            ->setCorrelativo($document->invoice_correlative)
            ->setFechaEmision($broadcast_date)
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

        $invoice->setDetails($items)
            ->setLegends([$legend]);

        return $invoice;
    }

    public function getBoletatDomPdf($id, $format = 'A4')
    {
        try {
            $document = SaleDocument::find($id);

            $invoice = $this->setDocument($document);

            $generator = new QrCodeGenerator(300);
            $dir = public_path() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tmp_qr';
            $cadenaqr = $this->stringQr($document);

            $qr_path = $generator->generateQR($cadenaqr, $dir, $invoice->getName() . '.png', 8, 2);


            $seller = User::find($document->user_id);

            $pdf = $this->util->generatePdf($invoice, $seller, $qr_path, $format, $document->status);
            $document->invoice_pdf = $pdf;
            $document->save();

            return array(
                'fileName' => $invoice->getName() . '.pdf',
                'filePath' => $document->invoice_pdf
            );
        } catch (Exception $e) {
            // El error va al log: imprimirlo en la respuesta volcaba la excepcion
            // completa (con su traza) y podia devolver gigabytes al navegador.
            Log::error('Boleta::getBoletatDomPdf no pudo generar el PDF del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }


    public function getBoletatPdf($id)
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
            Log::error('Boleta::getBoletatPdf no pudo generar el PDF del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }
    public function getBoletaXML($id)
    {
        try {
            $document = SaleDocument::find($id);

            // Las boletas se informan a SUNAT dentro de un resumen diario, que no
            // guarda el XML de cada comprobante. Si no quedo guardado, se firma aqui.
            if (! $document->invoice_xml || ! is_file($document->invoice_xml)) {
                $invoice = $this->setDocument($document);
                $see = $this->util->getSee();

                $document->invoice_xml = $this->util->writeXml($invoice, $see->getXmlSigned($invoice));
                $document->invoice_document_name = $invoice->getName();
                $document->save();
            }

            return array(
                'fileName' => $document->invoice_document_name . '.xml',
                'filePath' => $document->invoice_xml
            );
        } catch (Exception $e) {
            // Sin XML el correo sale igual, solo que sin ese adjunto: se avisa en el log.
            Log::warning('Boleta::getBoletaXML no pudo firmar el XML del documento '.$id.': '.$e->getMessage());

            return null;
        }
    }
    public function getBoletaCDR($id)
    {
        try {
            $document = SaleDocument::find($id);

            return array(
                'fileName' => $document->invoice_document_name . '.zip',
                'filePath' => $document->invoice_cdr
            );
        } catch (Exception $e) {
            Log::error('Boleta::getBoletaCDR no pudo leer el CDR del documento '.$id.': '.$e->getMessage());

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
