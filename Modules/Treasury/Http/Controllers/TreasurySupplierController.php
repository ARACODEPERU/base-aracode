<?php

namespace Modules\Treasury\Http\Controllers;

use App\Http\Controllers\ApisnetPeController;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Treasury\Entities\TreasurySupplier;
use Modules\Treasury\Services\TreasuryAuditService;

/**
 * Proveedores de pagos y compras. No se borran si tienen órdenes: se
 * desactivan para conservar el historial.
 */
class TreasurySupplierController extends Controller
{
    use ValidatesTreasuryRequests;

    public function __construct(private TreasuryAuditService $audit)
    {
    }

    public function store(Request $request)
    {
        $this->authorizePermission('treasury_proveedores');

        $data = $this->validated($request);

        $supplier = TreasurySupplier::create($data);

        $this->audit->log('supplier', $supplier->id, 'created', [], $supplier->only([
            'doc_type', 'doc_number', 'name', 'email', 'payment_terms_days',
            'bank_id', 'bank_account_number', 'bank_cci',
        ]));

        return back()->with('success', 'Proveedor registrado.');
    }

    public function update(Request $request, int $id)
    {
        $this->authorizePermission('treasury_proveedores');

        $supplier = TreasurySupplier::findOrFail($id);
        $before = $supplier->only([
            'name', 'doc_number', 'email', 'phone', 'payment_terms_days', 'status',
            'bank_id', 'bank_account_number', 'bank_cci',
        ]);

        $supplier->fill($this->validated($request, $supplier->id))->save();

        $this->audit->log('supplier', $supplier->id, 'updated', $before, $supplier->only([
            'name', 'doc_number', 'email', 'phone', 'payment_terms_days', 'status',
            'bank_id', 'bank_account_number', 'bank_cci',
        ]));

        return back()->with('success', 'Proveedor actualizado.');
    }

    public function destroy(int $id)
    {
        $this->authorizePermission('treasury_proveedores');

        $supplier = TreasurySupplier::findOrFail($id);

        if ($supplier->orders()->exists() || $supplier->recurringExpenses()->exists()) {
            $supplier->status = false;
            $supplier->save();

            $this->audit->log('supplier', $supplier->id, 'deactivated', ['status' => true], ['status' => false]);

            return back()->with('success', 'El proveedor tiene órdenes o gastos: se desactivó en lugar de eliminarse.');
        }

        $this->audit->log('supplier', $supplier->id, 'deleted', $supplier->only(['name', 'doc_number']), []);
        $supplier->delete();

        return back()->with('success', 'Proveedor eliminado.');
    }

    /**
     * Consulta el RUC o DNI en la API RENIEC/SUNAT del sistema para llenar
     * los datos del proveedor. No guarda nada: el formulario lo envía después.
     */
    public function consultDocument(Request $request)
    {
        $this->authorizePermission('treasury_proveedores');

        $data = $request->validate([
            'doc_type' => ['required', 'in:1,6'],
            'doc_number' => ['required', 'string', 'max:15'],
        ]);

        $type = (int) $data['doc_type'];
        $number = preg_replace('/\D/', '', (string) $data['doc_number']);
        $expected = $type === 6 ? 11 : 8;

        if (strlen($number) !== $expected) {
            return response()->json([
                'success' => false,
                'error' => $type === 6
                    ? 'El RUC debe tener 11 dígitos.'
                    : 'El DNI debe tener 8 dígitos.',
            ], 422);
        }

        // Decolecta es el proveedor vigente del sistema; migo.pe queda como respaldo.
        $api = app(ApisnetPeController::class);
        $result = $type === 6
            ? $api->consultaRUC($number)
            : $api->consultaDNI($number);

        if (empty($result['success'])) {
            $fallback = $type === 6
                ? $api->consultaRUCmigo($number)
                : $api->consultaDNImigo($number);

            if (! empty($fallback['success'])) {
                $result = $fallback;
            }
        }

        if (empty($result['success'])) {
            $error = trim((string) ($result['error'] ?? ''));

            if ($error === '' || strcasecmp($error, 'not found') === 0) {
                $error = 'No se encontraron datos para el documento consultado.';
            }

            return response()->json([
                'success' => false,
                'error' => $error,
            ]);
        }

        $person = $result['person'] ?? [];

        return response()->json([
            'success' => true,
            'source' => $type === 6 ? 'sunat' : 'reniec',
            'supplier' => [
                'name' => $person['razon_social'] ?? null,
                'trade_name' => $person['nombre_comercial'] ?? null,
                'address' => $person['direccion'] ?? null,
                'document_type' => (string) $type,
                'document_number' => $person['numero_documento'] ?? $person['document_number'] ?? $number,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'doc_type' => ['required', 'in:6,1,0'],
            'doc_number' => [
                'nullable', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('treasury_suppliers', 'doc_number')
                    ->where(fn ($query) => $query->where('doc_type', $request->input('doc_type')))
                    ->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:200'],
            'trade_name' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:250'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'bank_account_number' => ['nullable', 'string', 'max:40'],
            'bank_cci' => ['nullable', 'string', 'max:40'],
            'bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['boolean'],
        ]);
    }
}
