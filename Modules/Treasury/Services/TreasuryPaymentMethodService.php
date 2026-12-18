<?php

namespace Modules\Treasury\Services;

use App\Models\PaymentMethod;
use Illuminate\Support\Collection;
use Modules\Treasury\Entities\TreasuryAccount;

/**
 * Medios de pago disponibles para cobrar ventas y emitir comprobantes.
 *
 * Con Tesorería activada, el selector ofrece únicamente los métodos que
 * ingresan a una cuenta activa de Tesorería (banco, billetera o caja), de modo
 * que el dinero llegue a la cuenta elegida por el usuario. Con Tesorería
 * desactivada se mantiene el comportamiento anterior.
 */
class TreasuryPaymentMethodService
{
    public function __construct(
        private TreasurySettingsService $settings,
        private PaymentAccountResolver $resolver,
        private PaymentMethodCatalogService $catalog,
    ) {
    }

    public function enabled(): bool
    {
        return $this->settings->enabled();
    }

    /**
     * Métodos de pago que se muestran al crear facturas, boletas y ventas.
     *
     * @param  callable|null  $fallback  Lista a usar si Tesorería está desactivada.
     * @param  string|null  $currency  Moneda a filtrar (PEN por defecto). Null devuelve
     *                                 todas las monedas y cada método lleva su
     *                                 `currency_type_id` para que la pantalla filtre.
     * @return Collection<int, PaymentMethod>
     */
    public function forSales(?callable $fallback = null, ?string $currency = 'PEN'): Collection
    {
        if (! $this->enabled()) {
            return $fallback ? $fallback() : PaymentMethod::query()->orderBy('id')->get();
        }

        return $this->activeAccountMethods($currency);
    }

    /**
     * Un método por cada cuenta activa de Tesorería (se excluye detracción).
     * Cuando se indica moneda, solo devuelve cuentas de esa moneda.
     *
     * @return Collection<int, PaymentMethod>
     */
    public function activeAccountMethods(?string $currency = 'PEN'): Collection
    {
        // Alinea el catálogo con las cuentas bancarias y billeteras activas.
        $this->catalog->ensureForAccounts();

        $currency = $currency !== null && trim($currency) !== ''
            ? strtoupper(trim($currency))
            : null;

        $activeAccountIds = TreasuryAccount::query()
            ->active()
            ->where('type', '!=', TreasuryAccount::TYPE_DETRACTION)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $usedAccountIds = [];
        $methods = collect();

        PaymentMethod::query()->orderBy('id')->get()->each(function (PaymentMethod $method) use (&$usedAccountIds, $methods, $activeAccountIds, $currency) {
            $account = $this->resolver->resolveForMethodModel($method);

            if (! $account || ! in_array((int) $account->id, $activeAccountIds, true)) {
                return;
            }

            if (isset($usedAccountIds[(int) $account->id])) {
                return;
            }

            $accountCurrency = strtoupper((string) ($account->currency_type_id ?: 'PEN'));

            if ($currency !== null && $accountCurrency !== $currency) {
                return;
            }

            $usedAccountIds[(int) $account->id] = true;
            // La pantalla usa este dato cuando el comprobante permite elegir moneda.
            $method->setAttribute('currency_type_id', $accountCurrency);
            $methods->push($method);
        });

        return $methods->values();
    }

    /**
     * Método de pago de MercadoPago (carrito web y cobros online). Prefiere el
     * método que apunta a la billetera/cuenta activa de MercadoPago.
     */
    public function mercadoPagoMethod(): ?PaymentMethod
    {
        $account = $this->resolver->walletForName('MercadoPago');

        if ($account) {
            $accountId = (int) $account->id;

            $method = PaymentMethod::query()->orderBy('id')->get()->first(function (PaymentMethod $method) use ($accountId) {
                $resolved = $this->resolver->resolveForMethodModel($method);

                return $resolved && (int) $resolved->id === $accountId;
            });

            if ($method) {
                return $method;
            }
        }

        $this->catalog->ensureForAccounts();

        return PaymentMethod::query()
            ->whereRaw('LOWER(description) = ?', ['mercadopago'])
            ->orderBy('id')
            ->first();
    }

    public function mercadoPagoMethodId(): ?int
    {
        return $this->mercadoPagoMethod()?->id;
    }
}
