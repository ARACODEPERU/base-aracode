<?php

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ComplaintsBook;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exportaciones del Libro de Reclamaciones.
 *
 * Dos salidas, siempre en PDF o Excel:
 *  - el listado completo filtrado por rango de fechas de registro, y
 *  - un reclamo con sus datos y el historial de atenciones.
 *
 * El PDF se arma con DomPDF y el Excel con PhpSpreadsheet, igual que el resto
 * de exportaciones del sistema.
 */
class ComplaintsBookExportController extends Controller
{
    /** Estados del libro según el comentario de la columna `status`. */
    private const ESTADOS = [
        'RE' => 'Registrado',
        'ER' => 'En Revisión',
        'EP' => 'En Proceso',
        'AS' => 'Asignado',
        'AT' => 'Atendido',
        'CE' => 'Cerrado',
        'ES' => 'Escalado',
        'RA' => 'Reabierto',
    ];

    /** Tipos de bien reclamado, tal como los guarda la web. */
    private const TIPOS_BIEN = [
        'product' => 'Producto',
        'service' => 'Servicio',
    ];

    /** Cachés por petición de los catálogos que usa la exportación. */
    private ?array $documentos = null;

    private ?array $monedas = null;

    /**
     * Listado de reclamos por rango de fechas, en PDF o Excel.
     */
    public function exportList(Request $request)
    {
        $formato = $this->formato($request);
        [$desde, $hasta] = $this->rango($request);

        $books = $this->consulta($desde, $hasta)
            ->orderByDesc('id')
            // El PDF no debería crecer sin límite; el Excel admite más filas.
            ->limit($formato === 'pdf' ? 2000 : 10000)
            ->get();

        $filas = $books->map(fn (ComplaintsBook $book) => $this->fila($book))->all();
        $sufijo = now()->format('Ymd-His');

        if ($formato === 'pdf') {
            $pdf = Pdf::loadView('crm::complaints_book.list_pdf', [
                'filas' => $filas,
                'desde' => $desde,
                'hasta' => $hasta,
                'generado' => now()->format('d/m/Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $pdf->download('reclamos-' . $sufijo . '.pdf');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reclamos');

        $cabeceras = [
            'Fecha de registro', 'Folio', 'Nombre', 'Documento', 'Email', 'Teléfono',
            'Tipo de bien', 'Tipo de reclamación', 'Descripción del bien o servicio',
            'Reclamo', 'Pedido', 'Moneda', 'Monto', 'Estado', 'Atenciones',
        ];

        $sheet->fromArray($cabeceras, null, 'A1');
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);
        $sheet->getStyle('A1:O1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE9EEF5');

        $fila = 2;

        foreach ($filas as $registro) {
            $sheet->fromArray([
                $registro['fecha'],
                $registro['folio'],
                $registro['nombre'],
                $registro['documento'],
                $registro['email'],
                $registro['telefono'],
                $registro['tipo_bien'],
                $registro['tipo_reclamo'],
                $registro['descripcion'],
                $registro['reclamo'],
                $registro['pedido'],
                $registro['moneda'],
                $registro['monto'],
                $registro['estado'],
                $registro['atenciones'],
            ], null, 'A' . $fila);

            $fila++;
        }

        foreach ([
            'A' => 18, 'B' => 16, 'C' => 30, 'D' => 20, 'E' => 30, 'F' => 16,
            'G' => 14, 'H' => 18, 'I' => 35, 'J' => 45, 'K' => 45, 'L' => 12,
            'M' => 12, 'N' => 16, 'O' => 12,
        ] as $columna => $ancho) {
            $sheet->getColumnDimension($columna)->setWidth($ancho);
        }

        $sheet->getStyle('A2:O' . max(2, $fila - 1))->getAlignment()->setWrapText(true);

        return $this->descargarXlsx($spreadsheet, 'reclamos-' . $sufijo . '.xlsx');
    }

    /**
     * Un reclamo con todos sus datos y sus atenciones, en PDF o Excel.
     */
    public function exportOne(Request $request, $id)
    {
        $book = ComplaintsBook::with('attentions')->findOrFail($id);
        $formato = $this->formato($request);
        $detalle = $this->detalle($book);
        $atenciones = $this->atenciones($book);
        $sufijo = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $book->composite_code) ?: 'reclamo';

        if ($formato === 'pdf') {
            $pdf = Pdf::loadView('crm::complaints_book.pdf', [
                'book' => $book,
                'detalle' => $detalle,
                'estado' => $this->estado($book->status),
                'atenciones' => $atenciones,
                'generado' => now()->format('d/m/Y H:i'),
            ])->setPaper('a4', 'portrait');

            return $pdf->download('reclamo-' . $sufijo . '.pdf');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reclamo');

        $sheet->fromArray(['Campo', 'Valor'], null, 'A1');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getStyle('A1:B1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE9EEF5');

        $fila = 2;

        foreach ($detalle as $item) {
            $sheet->fromArray([$item['label'], $item['value']], null, 'A' . $fila);
            $fila++;
        }

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(70);
        $sheet->getStyle('A2:B' . max(2, $fila - 1))->getAlignment()->setWrapText(true);

        $atencionesSheet = $spreadsheet->createSheet();
        $atencionesSheet->setTitle('Atenciones');
        $atencionesSheet->fromArray([
            'Fecha de atención', 'Fecha de solución', 'Estado', 'Prioridad',
            'Medio de comunicación', 'Acciones realizadas', 'Respuesta del consumidor', 'Archivo adjunto',
        ], null, 'A1');
        $atencionesSheet->getStyle('A1:H1')->getFont()->setBold(true);
        $atencionesSheet->getStyle('A1:H1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE9EEF5');

        $fila = 2;

        foreach ($atenciones as $atencion) {
            $atencionesSheet->fromArray([
                $atencion['fecha_atencion'],
                $atencion['fecha_solucion'],
                $atencion['estado'],
                $atencion['prioridad'],
                $atencion['medio'],
                $atencion['acciones'],
                $atencion['respuesta'],
                $atencion['archivo'],
            ], null, 'A' . $fila);

            $fila++;
        }

        foreach (['A' => 18, 'B' => 18, 'C' => 16, 'D' => 12, 'E' => 28, 'F' => 45, 'G' => 45, 'H' => 30] as $columna => $ancho) {
            $atencionesSheet->getColumnDimension($columna)->setWidth($ancho);
        }

        $atencionesSheet->getStyle('A2:H' . max(2, $fila - 1))->getAlignment()->setWrapText(true);

        return $this->descargarXlsx($spreadsheet, 'reclamo-' . $sufijo . '.xlsx');
    }

    /** Consulta base del listado, con el rango de fechas de registro. */
    private function consulta(?string $desde, ?string $hasta): Builder
    {
        return ComplaintsBook::query()
            ->with('attentions')
            ->when($desde, fn (Builder $query) => $query->where('created_at', '>=', $desde . ' 00:00:00'))
            ->when($hasta, fn (Builder $query) => $query->where('created_at', '<=', $hasta . ' 23:59:59'));
    }

    /**
     * Fila del listado con los datos ya legibles.
     *
     * @return array<string, mixed>
     */
    private function fila(ComplaintsBook $book): array
    {
        return [
            'fecha' => optional($book->created_at)->format('d/m/Y H:i'),
            'folio' => $book->composite_code,
            'nombre' => $book->names,
            'documento' => trim($this->documento($book) . ' ' . $book->dni),
            'email' => $book->email,
            'telefono' => $book->telefono,
            'tipo_bien' => self::TIPOS_BIEN[$book->type_service] ?? $book->type_service,
            'tipo_reclamo' => ucfirst((string) $book->type_claim),
            'descripcion' => $book->description_service,
            'reclamo' => $book->claim,
            'pedido' => $book->called,
            'moneda' => $this->moneda($book),
            'monto' => $book->amount !== null ? number_format((float) $book->amount, 2, '.', '') : '',
            'estado' => $this->estado($book->status),
            'atenciones' => $book->attentions->count(),
        ];
    }

    /**
     * Detalle de un reclamo como pares etiqueta/valor.
     *
     * @return array<int, array{label: string, value: string}>
     */
    private function detalle(ComplaintsBook $book): array
    {
        return [
            ['label' => 'Número de folio', 'value' => (string) $book->composite_code],
            ['label' => 'Fecha de registro', 'value' => optional($book->created_at)->format('d/m/Y H:i') ?? ''],
            ['label' => 'Estado', 'value' => $this->estado($book->status)],
            ['label' => 'Nombre completo', 'value' => (string) $book->names],
            ['label' => 'Tipo de documento', 'value' => $this->documento($book)],
            ['label' => 'Número de documento', 'value' => (string) $book->dni],
            ['label' => 'Email', 'value' => (string) $book->email],
            ['label' => 'Teléfono', 'value' => (string) $book->telefono],
            ['label' => 'Tipo de bien contratado', 'value' => self::TIPOS_BIEN[$book->type_service] ?? (string) $book->type_service],
            ['label' => 'Descripción del bien o servicio', 'value' => (string) $book->description_service],
            ['label' => 'Tipo de reclamación', 'value' => ucfirst((string) $book->type_claim)],
            ['label' => 'Detalle del reclamo', 'value' => (string) $book->claim],
            ['label' => 'Pedido del consumidor', 'value' => (string) $book->called],
            ['label' => 'Monto reclamado', 'value' => trim($this->moneda($book) . ' ' . ($book->amount !== null ? number_format((float) $book->amount, 2, '.', '') : ''))],
            ['label' => 'Acepta tratamiento de datos', 'value' => $book->accepts ? 'Sí' : 'No'],
            [
                'label' => 'Documento legal vigente al registrar',
                'value' => trim(($book->legal_document_title ?: 'Libro de Reclamaciones')
                    . ($book->legal_document_version ? ' (v' . $book->legal_document_version . ')' : '')),
            ],
            ['label' => 'Atenciones registradas', 'value' => (string) $book->attentions->count()],
        ];
    }

    /**
     * Historial de atenciones del reclamo, con los datos ya legibles.
     *
     * @return array<int, array<string, string>>
     */
    private function atenciones(ComplaintsBook $book): array
    {
        return $book->attentions
            ->sortBy('date_start')
            ->map(fn ($attention) => [
                'fecha_atencion' => $attention->date_start ? Carbon::parse($attention->date_start)->format('d/m/Y') : '',
                'fecha_solucion' => $attention->date_end ? Carbon::parse($attention->date_end)->format('d/m/Y') : '',
                'estado' => $this->estado($attention->status),
                'prioridad' => (string) $attention->priority,
                'medio' => (string) $attention->means_communication,
                'acciones' => (string) $attention->internal_management_notes,
                'respuesta' => (string) $attention->consumer_response,
                'archivo' => (string) $attention->attached_file,
            ])
            ->values()
            ->all();
    }

    /** Nombre del estado del reclamo. */
    private function estado(?string $status): string
    {
        return self::ESTADOS[$status] ?? (string) $status;
    }

    /** Nombre del tipo de documento del consumidor. */
    private function documento(ComplaintsBook $book): string
    {
        if ($this->documentos === null) {
            $this->documentos = DB::table('identity_document_type')
                ->pluck('description', 'id')
                ->all();
        }

        return (string) ($this->documentos[$book->document_type_id] ?? $book->document_type_id);
    }

    /** Descripción de la moneda del monto reclamado. */
    private function moneda(ComplaintsBook $book): string
    {
        if ($this->monedas === null) {
            $this->monedas = DB::table('sunat_currency_types')
                ->pluck('description', 'id')
                ->all();
        }

        return (string) ($this->monedas[$book->currency] ?? $book->currency ?? '');
    }

    /** Formato pedido; Excel por defecto. */
    private function formato(Request $request): string
    {
        return $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
    }

    /**
     * Rango de fechas del filtro (Y-m-d). Si vienen invertidas se ordenan.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function rango(Request $request): array
    {
        $desde = $this->fecha($request->query('from'));
        $hasta = $this->fecha($request->query('to'));

        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [$desde, $hasta];
    }

    /** Fecha válida en formato Y-m-d, o null si viene vacía o mal escrita. */
    private function fecha($valor): ?string
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', substr(trim($valor), 0, 10))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Descarga el libro generado como .xlsx. */
    private function descargarXlsx(Spreadsheet $spreadsheet, string $nombre)
    {
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
