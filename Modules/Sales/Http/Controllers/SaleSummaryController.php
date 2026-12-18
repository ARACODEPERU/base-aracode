<?php

namespace Modules\Sales\Http\Controllers;

use App\Helpers\Invoice\Documents\Resumen;
use App\Models\SaleDocument;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Sales\Entities\SaleSummary;
use Modules\Sales\Entities\SaleSummaryDetail;

class SaleSummaryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Renderable
     */
    public function index()
    {
        $summaries = (new SaleSummary)->newQuery();

        if (request()->has('search') && request()->get('search')) {
            $summaries->whereDate('summary_date', '=', request()->input('search'));
        }
        if (request()->query('sort')) {
            $attribute = request()->query('sort');
            $sort_order = 'ASC';
            if (strncmp($attribute, '-', 1) === 0) {
                $sort_order = 'DESC';
                $attribute = substr($attribute, 1);
            }
            $summaries->orderBy($attribute, $sort_order);
        } else {
            $summaries->latest();
        }

        $summaries = $summaries->with('details.document');

        $summaries = $summaries->paginate(10)->onEachSide(2);

        return Inertia::render('Sales::Documents/Summary', [
            'summaries' => $summaries,
            'filters' => request()->all('search'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Renderable
     */
    public function store(Request $request)
    {
        $documents = $request->get('documents');
        $generation_date = $request->get('generation_date');

        try {
            $res = DB::transaction(function () use ($documents, $generation_date) {
                // El resumen diario de SUNAT es por moneda (PEN o USD): se agrupan
                // los comprobantes seleccionados y se crea un resumen por moneda.
                $ids = collect($documents)->pluck('id')->filter()->all();
                $documentsDb = SaleDocument::whereIn('id', $ids)->get()->keyBy('id');

                $groups = collect($documents)->groupBy(function ($doc) use ($documentsDb) {
                    $real = $documentsDb->get($doc['id'] ?? null);

                    return strtoupper((string) ($real?->invoice_type_currency ?: ($doc['invoice_type_currency'] ?? 'PEN')));
                });

                $results = [];

                foreach ($groups as $currency => $groupDocs) {
                    $summary = SaleSummary::create([
                        'generation_date' => $generation_date.' '.Carbon::now()->format('H:i:s'),
                        'summary_date' => Carbon::now()->format('Y-m-d H:i:s'),
                        'status' => 'registrado',
                        'user_id' => Auth::id(),
                    ]);

                    foreach ($groupDocs as $document) {
                        SaleSummaryDetail::create([
                            'document_id' => $document['id'],
                            'summary_id' => $summary->id,
                            'model_name' => SaleDocument::class,
                            'invoice_type_doc' => $document['invoice_type_doc'],
                            'invoice_serie' => $document['invoice_serie'],
                            'invoice_document_name' => $document['invoice_serie'].'-'.$document['number'],
                            'invoice_correlative' => $document['invoice_correlative'],
                            'status' => $document['status'],
                            'total' => $document['invoice_mto_imp_sale'],
                        ]);
                    }

                    $factura = new Resumen;
                    $result = $factura->create($summary, $groupDocs->values()->all());
                    $results[] = $result;

                    // Marcar documentos como Enviada solo si el envío fue exitoso o ya fue enviado antes
                    $shouldMarkSent = $result['success']
                        || ($result['is_already_sent'] ?? false);

                    if ($shouldMarkSent) {
                        foreach ($groupDocs as $document) {
                            SaleDocument::where('id', $document['id'])
                                ->update(['invoice_status' => 'Enviada']);
                        }
                    }
                }

                $failure = collect($results)->first(fn ($result) => empty($result['success']));

                if ($failure) {
                    return $failure;
                }

                return $results[0] ?? [
                    'success' => false,
                    'code' => null,
                    'message' => 'No hay comprobantes para enviar.',
                    'notes' => null,
                ];
            });

            return response()->json($res);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()]);
        }
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function searchDocuments($date)
    {
        $success = false;
        $documents = SaleDocument::select(
            'sale_documents.*',
            DB::raw('(SELECT description FROM sale_document_types WHERE sunat_id=invoice_type_doc) AS type_description')
        )
            ->whereDate('invoice_broadcast_date', $date)
            ->whereIn('invoice_type_doc', ['03'])
            ->where('invoice_status', 'Pendiente')
            ->get();

        // Verificar si cada documento ya tiene un resumen asociado
        $alreadySent = [];
        $documentIds = $documents->pluck('id')->toArray();

        if (! empty($documentIds)) {
            $alreadySentDocs = DB::table('sale_summary_details')
                ->whereIn('document_id', $documentIds)
                ->select('document_id', 'invoice_document_name', 'summary_id')
                ->get()
                ->groupBy('document_id');

            foreach ($documents as $doc) {
                if (isset($alreadySentDocs[$doc->id])) {
                    $doc->already_sent = true;
                    $doc->summary_ids = $alreadySentDocs[$doc->id]->pluck('summary_id')->toArray();
                    $doc->summary_count = count($doc->summary_ids);
                } else {
                    $doc->already_sent = false;
                    $doc->summary_ids = [];
                    $doc->summary_count = 0;
                }
            }
        }

        $hasAlreadySent = $documents->contains('already_sent', true);

        if (count($documents) > 0) {
            $success = true;
        } else {
            $success = false;
        }

        return response()->json([
            'success' => $success,
            'documents' => $documents,
            'has_already_sent' => $hasAlreadySent,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Renderable
     */
    public function checkSummary($id, $ticket)
    {
        $summary = new Resumen;
        $result = $summary->checkSummary($id, $ticket);

        return response()->json([
            'success' => $result['success'],
            'code' => $result['code'],
            'message' => $result['message'],
            'notes' => $result['notes'],
            'is_sunat_unavailable' => $result['is_sunat_unavailable'] ?? false,
            'is_already_sent' => $result['is_already_sent'] ?? false,
            'is_processing' => $result['is_processing'] ?? false,
        ]);
    }

    /**
     * Cambia manualmente el estado de un resumen diario.
     *
     * Permite a un usuario con permisos poner el resumen en estado 'Enviado'
     * para que vuelva a estar disponible la opción "Consultar", que es la que
     * consulta a SUNAT el resultado de aprobación usando el número de ticket.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', 'in:Enviado,Aceptado,Rechazado,fue_enviado,sunat_disponible,registrado'],
        ]);

        try {
            $summary = SaleSummary::findOrFail($id);

            $summary->update([
                'status' => $request->input('status'),
                'response_code' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado correctamente.',
                'status' => $summary->status,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'El resumen no existe.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function retrySummary($id)
    {
        try {
            $summary = SaleSummary::findOrFail($id);

            if ($summary->status !== 'sunat_disponible') {
                return response()->json([
                    'success' => false,
                    'message' => 'El resumen no está en estado de reintento.',
                ]);
            }

            $documents = SaleDocument::join('sale_summary_details', 'sale_summary_details.document_id', 'sale_documents.id')
                ->select('sale_documents.*')
                ->where('summary_id', $id)
                ->get()
                ->toArray();

            $factura = new Resumen;
            $result = $factura->create($summary, $documents);

            if ($result['success'] || ($result['is_already_sent'] ?? false)) {
                foreach ($documents as $document) {
                    SaleDocument::where('id', $document['id'])
                        ->update(['invoice_status' => 'Enviada']);
                }
            }

            return response()->json([
                'success' => $result['success'],
                'code' => $result['code'],
                'message' => $result['message'],
                'is_sunat_unavailable' => $result['is_sunat_unavailable'] ?? false,
                'is_already_sent' => $result['is_already_sent'] ?? false,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function destroySummary($id)
    {
        try {
            $summary = SaleSummary::find($id);
            $documents = SaleDocument::join('sale_summary_details', 'sale_summary_details.document_id', 'sale_documents.id')
                ->select('sale_documents.*')
                ->where('summary_id', $summary->id)
                ->get();
            foreach ($documents as $document) {
                SaleDocument::where('id', $document['id'])
                    ->update([
                        'invoice_status' => 'Pendiente',
                        'invoice_response_code' => 0,
                        'invoice_response_description' => null,
                    ]);
            }

            $summary->delete();

            return [
                'success' => true,
                'message' => 'resumen eliminado',
            ];
        } catch (Exception $e) {
            var_dump($e);
        }
    }

    public function downloadFile($id, $type)
    {
        $sum = SaleSummary::find($id);
        if ($type == 'XML') {
            $content_type = 'application/xml';
            $fileName = $sum->summary_name.'.xml';

            return response()->download($sum->xml, $fileName, ['content-type' => $content_type]);
        } else {
            $content_type = 'application/zip';
            $fileName = $sum->summary_name.'.zip';

            return response()->download($sum->cdr, $fileName, ['content-type' => $content_type]);
        }

    }
}
