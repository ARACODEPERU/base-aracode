<?php

namespace Modules\Treasury\Services;

use App\Models\BankAccount;
use App\Models\PaymentMethod;
use Illuminate\Support\Collection;
use Modules\Treasury\Entities\TreasuryAccount;

/**
 * Resuelve a qué cuenta de tesorería pertenece un método de pago.
 *
 * Reglas:
 *  - Método con bank_account_id configurada -> cuenta tipo "bank" de esa cuenta.
 *  - Método cuyo nombre coincide con una billetera registrada (Yape, Plin,
 *    MercadoPago...) -> cuenta tipo "wallet" de esa billetera.
 *  - Métodos excluidos por config (efectivo) o sin cuenta -> null
 *    (no se registra movimiento, no rompe el flujo de venta).
 */
class PaymentAccountResolver
{
    /**
     * Descripciones de métodos de pago excluidos del libro (en minúsculas).
     *
     * @var array<int, string>
     */
    private array $excluded;

    public function __construct()
    {
        $this->excluded = collect(config('treasury.excluded_payment_methods', ['efectivo']))
            ->map(fn ($item) => mb_strtolower(trim((string) $item)))
            ->all();
    }

    /**
     * Cuenta de tesorería para un método de pago dado (o null si no aplica).
     */
    public function resolveForMethod(?int $paymentMethodId): ?TreasuryAccount
    {
        if (! $paymentMethodId) {
            return null;
        }

        $method = PaymentMethod::find($paymentMethodId);

        if (! $method) {
            return null;
        }

        return $this->resolveForMethodModel($method);
    }

    /**
     * Variante por modelo, útil para no reconsultar el mismo método en bucles.
     */
    public function resolveForMethodModel(PaymentMethod $method): ?TreasuryAccount
    {
        // 0) Efectivo: el dinero cobrado en efectivo llega a la cuenta Efectivo/Caja.
        // El libro bancario lo ignora aparte (TreasuryIntegrationService).
        if (in_array(mb_strtolower(trim($method->description)), $this->excluded, true)) {
            return TreasuryAccount::query()
                ->active()
                ->cash()
                ->first();
        }

        // 1) Cuenta de Tesorería asignada explícitamente desde el catálogo
        //    de métodos de pago (Ventas > Administración).
        if (filled($method->treasury_account_id)) {
            return TreasuryAccount::query()
                ->active()
                ->whereKey((int) $method->treasury_account_id)
                ->first();
        }

        // 2) Método configurado con cuenta bancaria explícita
        if (filled($method->bank_account_id)) {
            return $this->bankAccountFor((int) $method->bank_account_id);
        }

        // 3) Método de billetera por nombre (Yape, Plin, MercadoPago...)
        return $this->walletForName($method->description);
    }

    /**
     * Ids de los métodos que no entran al libro (efectivo). El panel de
     * efectivo usa la misma definición para no divergir del libro.
     *
     * @return array<int, int>
     */
    public function excludedMethodIds(): array
    {
        if (empty($this->excluded)) {
            return [];
        }

        return PaymentMethod::query()->get()
            ->filter(fn (PaymentMethod $method) => in_array(
                mb_strtolower(trim((string) $method->description)),
                $this->excluded,
                true
            ))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Cuenta de tesorería de una cuenta bancaria vinculada explícitamente.
     *
     * Exige que la cuenta bancaria exista y esté activa, que la cuenta de
     * tesorería esté activa y que ambas declaren la misma moneda. Si algo no
     * cuadra devuelve null: el movimiento queda como "ignored" en lugar de
     * registrarse en una cuenta equivocada.
     */
    private function bankAccountFor(int $bankAccountId): ?TreasuryAccount
    {
        $bankAccount = BankAccount::query()
            ->whereKey($bankAccountId)
            ->where('status', true)
            ->first();

        if (! $bankAccount) {
            return null;
        }

        return TreasuryAccount::query()
            ->active()
            ->banks()
            ->where('bank_account_id', $bankAccount->id)
            ->where('currency_type_id', $bankAccount->currency_type_id)
            ->first();
    }

    /**
     * Cuenta tipo wallet cuya billetera coincide con el nombre dado.
     */
    public function walletForName(?string $name): ?TreasuryAccount
    {
        $needle = $this->normalizeName($name);

        if ($needle === '') {
            return null;
        }

        $wallets = $this->walletAccounts();

        return $wallets->first(function (TreasuryAccount $account) use ($needle) {
            $billetera = $account->companyBilletera?->billetera;

            if (! $billetera) {
                return false;
            }

            return $this->normalizeName($billetera->short_name) === $needle
                || $this->normalizeName($billetera->full_name) === $needle
                || str_contains($this->normalizeName($billetera->full_name), $needle)
                || str_contains($needle, $this->normalizeName($billetera->short_name));
        });
    }

    /**
     * Cache de cuentas wallet con su billetera precargada (por instancia, no
     * estático: así no sobrevive a la creación de una cuenta nueva ni entre
     * ejecuciones distintas del mismo proceso).
     */
    private ?Collection $walletCache = null;

    private function walletAccounts(): Collection
    {
        if ($this->walletCache === null) {
            $this->walletCache = TreasuryAccount::query()
                ->active()
                ->wallets()
                ->with(['companyBilletera.billetera'])
                ->get();
        }

        return $this->walletCache;
    }

    private function normalizeName(?string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $value) ?? ''));
    }
}
