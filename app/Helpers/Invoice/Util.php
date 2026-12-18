<?php

namespace App\Helpers\Invoice;

use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Greenter\Data\DocumentGeneratorInterface;
use Greenter\Data\GeneratorFactory;
use Greenter\Data\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Report\HtmlReport;
use Greenter\Report\PdfReport;
use Greenter\Report\Resolver\DefaultTemplateResolver;
use Greenter\Report\XmlUtils;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Modules\Sales\Support\SalesA4Template;

final class Util
{
    /**
     * @var Util
     */
    private static $current;

    /**
     * @var SharedStore
     */
    public $shared;

    protected $company;

    protected $certificate;

    protected $user;

    protected $password;

    protected $ruc;

    protected $mode;

    public $service;

    public $folder;

    private function __construct()
    {
        $this->shared = new SharedStore;
        $this->company = Company::first();
        $this->mode = $this->company->mode;

        $this->setCredentials($this->company);
        $this->setServiceEndpoint();
        $this->folder = public_path('storage'.DIRECTORY_SEPARATOR.'invoice');
    }

    public static function getInstance(): Util
    {
        if (! self::$current instanceof self) {
            self::$current = new self;
        }

        return self::$current;
    }

    protected function setCredentials($company)
    {
        if ($this->mode == 'prod') {
            $this->certificate = __DIR__.DIRECTORY_SEPARATOR.'Certificates'.DIRECTORY_SEPARATOR.$company->certificate_sunat;
            $this->ruc = $company->ruc;
            $this->user = $company->user_sunat;
            $this->password = $company->key_sunat;
        } elseif ($this->mode == 'demo') {
            $this->certificate = __DIR__.DIRECTORY_SEPARATOR.'Certificates'.DIRECTORY_SEPARATOR.'certificate.pem';
            $this->ruc = '20000000001';
            $this->user = 'MODDATOS';
            $this->password = 'moddatos';
        }
    }

    protected function setServiceEndpoint()
    {
        $this->service = ($this->mode == 'prod') ? SunatEndpoints::FE_PRODUCCION : SunatEndpoints::FE_BETA;
    }

    /**
     * Endpoint del WebService de Guías de Remisión (distinto al de facturación).
     */
    public function getGuiaService(): string
    {
        return $this->mode === 'prod'
            ? SunatEndpoints::GUIA_PRODUCCION
            : SunatEndpoints::GUIA_BETA;
    }

    public function getSee()
    {
        $see = new See;

        $certificate = file_get_contents($this->certificate);

        if ($certificate === false) {
            throw new Exception('No se pudo cargar el certificado');
        }

        $see->setCertificate($certificate);
        $see->setService($this->service);
        $see->setClaveSOL($this->ruc, $this->user, $this->password);

        return $see;
    }

    public function getSeeApi()
    {
        $api = new \Greenter\Api([
            'auth' => 'https://gre-test.nubefact.com/v1',
            'cpe' => 'https://gre-test.nubefact.com/v1',
        ]);
        // $certificate = file_get_contents(__DIR__ . '/../resources/cert.pem');
        $certificate = file_get_contents($this->certificate);

        if ($certificate === false) {
            throw new Exception('No se pudo cargar el certificado');
        }

        return $api->setBuilderOptions([
            'strict_variables' => true,
            'optimizations' => 0,
            'debug' => true,
            'cache' => false,
        ])
            ->setApiCredentials('test-85e5b0ae-255c-4891-a595-0b98c65c9854', 'test-Hty/M6QshYvPgItX2P0+Kw==')
            ->setClaveSOL('20161515648', 'MODDATOS', 'MODDATOS')
            ->setCertificate($certificate);
    }

    public function getGRECompany(): \Greenter\Model\Company\Company
    {
        return (new \Greenter\Model\Company\Company)
            ->setRuc($this->company->ruc)
            ->setRazonSocial($this->company->business_name);
    }

    public function getErrorResponse(\Greenter\Model\Response\Error $error): string
    {
        $result = <<<HTML
        <h2 class="text-danger">Error:</h2><br>
        <b>Código:</b>{$error->getCode()}<br>
        <b>Descripción:</b>{$error->getMessage()}<br>
        HTML;

        return $result;
    }

    public function writeXml(DocumentInterface $document, ?string $xml): string
    {
        return $this->writeFile($document->getName().'.xml', $xml);
    }

    /**
     * Genera y firma el XML del comprobante con el mismo builder que usa el
     * envio a SUNAT, pero sin comunicarse con SUNAT, y lo guarda junto a los
     * demas archivos (public/storage/invoice). Se usa cuando el comprobante
     * todavia no fue enviado y el XML hace falta igual, por ejemplo para
     * adjuntarlo al correo del cliente.
     */
    public function writeSignedXml(DocumentInterface $document): ?string
    {
        $xml = $this->getSee()->getXmlSigned($document);

        if (! $xml) {
            return null;
        }

        return $this->writeXml($document, $xml);
    }

    public function writeCdr(DocumentInterface $document, ?string $zip): string
    {
        return $this->writeFile('R-'.$document->getName().'.zip', $zip);
    }

    public function writeFile(?string $filename, ?string $content): string
    {
        if (getenv('GREENTER_NO_FILES')) {
            return '';
        }

        $fileDir = $this->folder;

        if (! file_exists($fileDir)) {
            mkdir($fileDir, 0777, true);
        }
        $filePath = $fileDir.DIRECTORY_SEPARATOR.$filename;

        file_put_contents($filePath, $content);

        return $filePath;
    }

    public function generatePdf(DocumentInterface $document, $seller = null, $qr_path = null, $format = 'A4', $status = 1, $forma_pago = 'Contado')
    {
        $format = strtolower((string) $format);
        if ($format === 'ticket') {
            $format = 't80';
        } elseif ($format === 'a4') {
            $format = 'A4';
        }

        $params = self::getParametersPdf($this->company, $seller, $forma_pago);

        $fileDir = public_path().DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'invoice';

        if (! file_exists($fileDir)) {
            mkdir($fileDir, 0777, true);
        }

        $filename = $document->getName().'.pdf';
        $filePath = $fileDir.DIRECTORY_SEPARATOR.$filename;

        // Tipo de cambio guardado del comprobante (solo se usa en la vista para
        // convertir el monto de detraccion, que SUNAT exige en soles).
        $documentModel = \App\Models\SaleDocument::query()
            ->where('invoice_type_doc', $document->getTipoDoc())
            ->where('invoice_serie', $document->getSerie())
            ->where('invoice_correlative', $document->getCorrelativo())
            ->first();
        $exchangeRate = $documentModel?->exchange_rate;

        if ($format == 'A4') {
            $pdf = Pdf::loadView(
                SalesA4Template::electronicView($document->getTipoDoc()),
                [
                    'document' => $document,
                    'params' => $params,
                    'qr_path' => $qr_path,
                    'status' => $status,
                    'exchangeRate' => $exchangeRate,
                ]
            );

            $pdf->setPaper('a4', 'portrait');
        } elseif ($format == 't80') {
            $pdf = Pdf::loadView('sales::sales.invoice_ticket_pdf', [
                'document' => $document,
                'params' => $params,
                'qr_path' => $qr_path,
                'status' => $status,
                'exchangeRate' => $exchangeRate,
            ]);
            $pdf->setPaper([0, 0, 273, 1000], 'portrait');
        } else {
            throw new \InvalidArgumentException("Formato PDF no soportado: {$format}");
        }

        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->render();
        $pdf->save($filePath);

        return $filePath;
    }

    public function getPdf(DocumentInterface $document, $seller = null): ?string
    {

        $fileDir = $this->folder.DIRECTORY_SEPARATOR.'cache';

        $html = new HtmlReport('', [
            'cache' => $fileDir,
            'strict_variables' => true,
        ]);

        $resolver = new DefaultTemplateResolver;

        $template = $resolver->getTemplate($document);

        $html->setTemplate($template);

        $render = new PdfReport($html);
        $render->setOptions([
            'no-outline',
            'print-media-type',
            'viewport-size' => '1280x1024',
            'page-width' => '21cm',
            'page-height' => '29.7cm',
            'footer-html' => __DIR__.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'footer.html',
        ]);

        $binPath = self::getPathBin();

        if (file_exists($binPath)) {
            $render->setBinPath($binPath);
        }

        $hash = $this->getHash($document);

        $params = self::getParametersPdf($this->company, $seller);

        $params['system']['hash'] = $hash;
        $params['user']['footer'] = '<div>consulte en <a href="'.route('find_electronic_invoice').'">BUSCAR</a></div>';

        $pdf = $render->render($document, $params);

        if ($pdf === null) {

            $error = $render->getExporter()->getError();
            echo 'Error: '.$error;
            exit();
        }

        // Write html
        $this->writeFile($document->getName().'.html', $render->getHtml());

        return $pdf;
    }

    public function getGenerator(string $type): ?DocumentGeneratorInterface
    {
        $factory = new GeneratorFactory;
        $factory->shared = $this->shared;

        return $factory->create($type);
    }

    /**
     * @return array<SaleDetail>
     */
    public function generator(SaleDetail $item, int $count): array
    {
        $items = [];

        for ($i = 0; $i < $count; $i++) {
            $items[] = $item;
        }

        return $items;
    }

    public function showPdf(?string $content, ?string $filename): string
    {
        $file = $this->writeFile($filename, $content);
        // header('Content-type: application/pdf');
        // header('Content-Disposition: inline; filename="' . $filename . '"');
        // header('Content-Transfer-Encoding: binary');
        // header('Content-Length: ' . strlen($content));
        // echo $content;

        return $file;
    }

    public static function getPathBin(): string
    {
        $path = __DIR__.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR;
        if (self::isWindows()) {
            $path .= 'wkhtmltopdf.exe';
        } else {
            $path .= 'wkhtmltox.deb';
        }

        return $path;
    }

    public static function isWindows(): bool
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }

    private function getHash(DocumentInterface $document): ?string
    {
        $see = $this->getSee('');

        $xml = $see->getXmlSigned($document);

        return (new XmlUtils)->getHashSign($xml);
        // return null;
    }

    /**
     * @return array<string, array<string, array<int, array<string, string>>|bool|string>>
     */
    private static function getParametersPdf($company, $seller = null, $forma_pago = 'Contado'): array
    {

        $seller_name = 'ARACODE SELLER';

        if ($seller) {
            $seller_name = $seller->name;
        }

        return [
            'system' => [
                'logo' => null,
                'hash' => '',
            ],
            'user' => [
                'resolucion' => '212321',
                'header' => $company->phone,
                'extras' => [
                    [
                        'name' => 'FORMA DE PAGO',
                        'value' => $forma_pago,
                    ],
                    [
                        'name' => 'VENDEDOR',
                        'value' => $seller_name,
                    ],
                ],
            ],
        ];
    }
}
