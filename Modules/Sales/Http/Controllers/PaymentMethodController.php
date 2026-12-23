<?php

namespace Modules\Sales\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Treasury\Entities\TreasuryAccount;
use Modules\Treasury\Services\PaymentAccountResolver;

class PaymentMethodController extends Controller
{
    /**
     * Listado de métodos de pago (Ventas > Administración).
     */
    public function index(PaymentAccountResolver $resolver): Response
    {
        $accounts = TreasuryAccount::query()
            ->active()
            ->where('type', '!=', TreasuryAccount::TYPE_DETRACTION)
            ->orderBy('type')
            ->orderBy('id')
            ->get();

        $accountsById = $accounts->keyBy('id');

        $paymentMethods = PaymentMethod::query()
            ->orderBy('description')
            ->get()
            ->map(function (PaymentMethod $method) use ($resolver, $accountsById) {
                $resolved = filled($method->treasury_account_id)
                    ? $accountsById->get((int) $method->treasury_account_id)
                    : $resolver->resolveForMethodModel($method);

                // Cuenta efectiva con la que Tesorería registra el cobro.
                if (! $resolved) {
                    $resolved = $resolver->resolveForMethodModel($method);
                }

                $isSystem = $this->isSystemMethod($method);
                $nameBound = $this->isBoundByName($method, $resolver);
                $usage = $this->usageModules($method);

                $deleteBlockReason = null;
                if ($isSystem) {
                    $deleteBlockReason = 'Es un método del sistema y no se puede eliminar.';
                } elseif ($nameBound) {
                    $deleteBlockReason = 'Tesorería lo reconoce automáticamente por su nombre.';
                } elseif (! empty($usage)) {
                    $deleteBlockReason = 'Tiene registros asociados: ' . implode(', ', $usage) . '.';
                }

                return [
                    'id' => $method->id,
                    'description' => $method->description,
                    'number' => $method->number,
                    'number_cci' => $method->number_cci,
                    'treasury_account_id' => $method->treasury_account_id,
                    'resolved_account_id' => $resolved?->id,
                    'account_label' => $resolved
                        ? trim($resolved->displayName()) . ' (' . $resolved->currency_type_id . ')'
                        : null,
                    'bank_account_id' => $method->bank_account_id,
                    'name_locked' => $isSystem || $nameBound,
                    'is_system' => $isSystem,
                    'usage' => $usage,
                    'delete_block_reason' => $deleteBlockReason,
                ];
            })
            ->values();

        return Inertia::render('Sales::PaymentMethods/List', [
            'paymentMethods' => $paymentMethods,
            'treasuryAccounts' => $accounts->map(fn (TreasuryAccount $account) => [
                'id' => $account->id,
                'label' => trim($account->displayName()) . ' (' . $account->currency_type_id . ')',
                'type' => $account->type,
                'currency' => $account->currency_type_id,
            ])->values(),
        ]);
    }

    /**
     * Crea un método de pago en el catálogo.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // Asignación directa: PaymentMethod no declara $fillable.
        $method = new PaymentMethod();
        $method->description = $data['description'];
        $method->number = $data['number'] ?? null;
        $method->number_cci = $data['number_cci'] ?? null;
        $method->treasury_account_id = $data['treasury_account_id'] ?? null;
        $method->save();

        return back();
    }

    /**
     * Actualiza un método de pago del catálogo.
     */
    public function update(Request $request, PaymentMethod $paymentMethod, PaymentAccountResolver $resolver): RedirectResponse
    {
        $data = $this->validated($request, $paymentMethod->id);

        $nuevaDescripcion = $data['description'];
        if ($nuevaDescripcion !== $paymentMethod->description
            && ($this->isSystemMethod($paymentMethod) || $this->isBoundByName($paymentMethod, $resolver))) {
            throw ValidationException::withMessages([
                'description' => 'El sistema reconoce este método por su nombre (Efectivo o billetera). No se puede cambiar la descripción.',
            ]);
        }

        $paymentMethod->description = $nuevaDescripcion;
        $paymentMethod->number = $data['number'] ?? null;
        $paymentMethod->number_cci = $data['number_cci'] ?? null;
        $paymentMethod->treasury_account_id = $data['treasury_account_id'] ?? null;
        $paymentMethod->save();

        return back();
    }

    /**
     * Elimina un método de pago solo si no tiene registros asociados.
     */
    public function destroy(PaymentMethod $paymentMethod, PaymentAccountResolver $resolver): JsonResponse
    {
        if ($this->isSystemMethod($paymentMethod)) {
            return response()->json([
                'success' => false,
                'message' => 'Es un método del sistema y no se puede eliminar.',
            ], 422);
        }

        if ($this->isBoundByName($paymentMethod, $resolver)) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: Tesorería lo reconoce automáticamente por su nombre.',
            ], 422);
        }

        $usage = $this->usageModules($paymentMethod);
        if (! empty($usage)) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: tiene registros asociados (' . implode(', ', $usage) . ').',
            ], 422);
        }

        $paymentMethod->delete();

        return response()->json([
            'success' => true,
            'message' => 'Método de pago eliminado correctamente.',
        ]);
    }

    /**
     * Validación compartida por crear y editar.
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        if ($request->has('description')) {
            $request->merge([
                'description' => trim((string) $request->input('description')),
            ]);
        }

        $unique = Rule::unique('payment_methods', 'description');
        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return $request->validate([
            'description' => ['required', 'string', 'max:150', $unique],
            'number' => ['nullable', 'string', 'max:100'],
            'number_cci' => ['nullable', 'string', 'max:100'],
            'treasury_account_id' => [
                'nullable',
                'integer',
                Rule::exists('treasury_accounts', 'id')
                    ->where('status', 1)
                    ->where('type', '!=', TreasuryAccount::TYPE_DETRACTION),
            ],
        ], [
            'description.required' => 'Ingrese la descripción del método de pago.',
            'description.unique' => 'Ya existe un método de pago con esa descripción.',
            'treasury_account_id.exists' => 'La cuenta de Tesorería seleccionada no está activa.',
        ]);
    }

    /**
     * Métodos base del sistema (no se renombran ni se eliminan).
     */
    private function isSystemMethod(PaymentMethod $method): bool
    {
        $name = mb_strtolower(trim((string) $method->description));

        return (int) $method->id === 1
            || in_array($name, ['efectivo', 'mercadopago'], true);
    }

    /**
     * Método cuyo cobro se resuelve por nombre (billetera) sin cuenta explícita.
     */
    private function isBoundByName(PaymentMethod $method, PaymentAccountResolver $resolver): bool
    {
        if ($this->isSystemMethod($method)) {
            return true;
        }

        if (filled($method->treasury_account_id) || filled($method->bank_account_id)) {
            return false;
        }

        return $resolver->walletForName($method->description) !== null;
    }

    /**
     * Módulos con registros que usan el método de pago.
     *
     * @return array<int, string>
     */
    private function usageModules(PaymentMethod $method): array
    {
        $id = (int) $method->id;
        $modules = [];

        $relations = [
            ['sale_payment_quotas', 'payment_method_id', 'cuotas de pago'],
            ['sale_payment_schedule_destinations', 'method_id', 'cronogramas de pago'],
            ['treasury_transactions', 'payment_method_id', 'movimientos de tesorería'],
            ['treasury_source_movements', 'payment_method_id', 'movimientos de origen'],
            ['treasury_payment_orders', 'payment_method_id', 'órdenes de pago'],
            ['treasury_recurring_expenses', 'payment_method_id', 'gastos recurrentes'],
            ['even_local_rental_payments', 'payment_method_id', 'pagos de alquiler'],
        ];

        foreach ($relations as [$table, $column, $label]) {
            if (Schema::hasTable($table) && DB::table($table)->where($column, $id)->exists()) {
                $modules[] = $label;
            }
        }

        if (Schema::hasTable('sales') && $this->salesUsePaymentMethod($id)) {
            $modules[] = 'ventas';
        }

        return $modules;
    }

    /**
     * ¿Alguna venta guardó cobros con este método? (`sales.payments` JSON)
     */
    private function salesUsePaymentMethod(int $id): bool
    {
        $json = "(CASE WHEN JSON_TYPE(payments) = 'STRING' THEN CAST(JSON_UNQUOTE(payments) AS JSON) ELSE payments END)";

        try {
            return DB::table('sales')
                ->whereNotNull('payments')
                ->where('payments', '<>', '')
                ->whereRaw('JSON_VALID(payments)')
                ->whereRaw("(JSON_TYPE(payments) <> 'STRING' OR JSON_VALID(JSON_UNQUOTE(payments)))")
                ->whereRaw(
                    "(JSON_CONTAINS({$json}, JSON_OBJECT('type', ?))
                      OR JSON_CONTAINS({$json}, JSON_OBJECT('type', ?))
                      OR JSON_CONTAINS({$json}, JSON_OBJECT('payment_method_id', ?))
                      OR JSON_CONTAINS({$json}, JSON_OBJECT('payment_method_id', ?)))",
                    [$id, (string) $id, $id, (string) $id]
                )
                ->exists();
        } catch (\Throwable $e) {
            return DB::table('sales')
                ->where('payments', 'like', '%"type":' . $id . '%')
                ->exists();
        }
    }
}
