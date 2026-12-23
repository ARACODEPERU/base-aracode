<?php

namespace Modules\Treasury\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Treasury\Entities\TreasuryAccount;
use Modules\Treasury\Entities\TreasuryTransaction;
use Modules\Treasury\Entities\TreasuryTransfer;
use Modules\Treasury\Entities\TreasuryTransferProfile;
use Modules\Treasury\Exceptions\TreasuryOperationException;

/**
 * Transferencias entre cuentas de Tesorería.
 *
 * Reglas:
 * - La comisión del destino siempre se cobra sobre el monto acreditado.
 * - La comisión del origen se cobra solo cuando la transferencia es entre
 *   cuentas propias (siempre lo son aquí) y el usuario la activa.
 * - Las comisiones entre cuentas propias NO llevan IGV; junto con el ITF se
 *   registran como egresos propios con su categoría: son gastos, no parte del
 *   monto movido.
 * - El ITF se aplica salvo que el check "cuenta propia libre de ITF" esté
 *   activo para ese par.
 * - Si origen y destino tienen monedas distintas se exige tipo de cambio
 *   SUNAT y se registra el monto convertido en cada cuenta. Sin TC no se
 *   transfiere: nunca se copia el mismo número a dos monedas.
 * - La elección de comisiones e ITF se guarda por par origen-destino.
 */
class TreasuryTransferService
{
    public function __construct(
        private FeeCalculator $fees,
        private TreasuryCurrencyService $currency,
        private TreasuryAuditService $audit,
    ) {
    }

    /**
     * Calcula la transferencia sin guardarla (para el desglose en pantalla).
     *
     * @return array<string, float|bool|string|null>
     */
    public function preview(
        float $amount,
        float $fromFixedFee,
        float $fromPercentFee,
        float $toFixedFee,
        float $toPercentFee,
        bool $ownAccountItfFree,
        bool $chargeOriginFee,
        ?string $fromCurrency = null,
        ?string $toCurrency = null,
        ?float $exchangeRate = null,
    ): array {
        $fromCurrency = $this->currency->normalize($fromCurrency);
        $toCurrency = $this->currency->normalize($toCurrency ?? $fromCurrency);

        $rate = $fromCurrency === $toCurrency
            ? 1.0
            : ($exchangeRate ?: ($this->currency->rate($fromCurrency === 'PEN' ? $toCurrency : $fromCurrency)['rate'] ?? null));

        $destinationAmount = $fromCurrency === $toCurrency
            ? round($amount, 2)
            : $this->currency->convert($amount, $fromCurrency, $toCurrency);

        $conversionMissing = $destinationAmount === null;
        $destinationAmount = $destinationAmount ?? round($amount, 2);

        // Las comisiones entre bancos o cuentas propias no generan IGV.
        $fromFee = $chargeOriginFee
            ? $this->fees->commission($amount, $fromFixedFee, $fromPercentFee, false)
            : ['comision' => 0.0, 'igv' => 0.0, 'total' => 0.0];
        $toFee = $this->fees->commission($destinationAmount, $toFixedFee, $toPercentFee, false);

        // ITF: se calcula sobre el monto que sale de la cuenta origen.
        $itf = $ownAccountItfFree ? 0.0 : $this->fees->itf($amount);

        $net = round($destinationAmount - $toFee['total'], 2);

        return [
            'monto' => round($amount, 2),
            'from_currency' => $fromCurrency,
            'to_currency' => $toCurrency,
            'tipo_cambio' => $rate !== null ? round((float) $rate, 4) : null,
            'monto_destino' => $destinationAmount,
            'comision_origen' => round($fromFee['comision'], 2),
            // Se mantiene en 0: la comisión de transferencia no causa IGV.
            'igv_origen' => 0.0,
            'comision_destino' => round($toFee['comision'], 2),
            'igv_destino' => 0.0,
            'gastos_origen' => round($fromFee['total'] + $itf, 2),
            'gastos_destino' => round($toFee['total'], 2),
            'itf' => round($itf, 2),
            'neto_recibido' => max(0, $net),
            'conversion_faltante' => $conversionMissing,
        ];
    }

    /**
     * Registra la salida y los gastos de origen; el abono al destino se registra
     * en la misma transacción si ya llegó, o al vencer la fecha programada.
     *
     * @param  array{from_fixed_fee: float, from_percent_fee: float, to_fixed_fee: float, to_percent_fee: float, own_account_itf_free: bool, charge_origin_fee: bool, exchange_rate?: float|null}  $data
     */
    public function transfer(
        TreasuryAccount $from,
        TreasuryAccount $to,
        float $amount,
        string $date,
        array $data,
        ?string $reference = null,
        ?int $userId = null,
    ): TreasuryTransfer {
        if ($from->id === $to->id) {
            throw new \InvalidArgumentException('La cuenta origen y destino no pueden ser la misma.');
        }

        // La cuenta de detracción solo paga IGV o libera saldo con contraseña.
        if ($from->isDetraction() || $to->isDetraction()) {
            throw new \InvalidArgumentException('La cuenta de detracción no participa en transferencias. Usa «Liberar a cuenta» en su pantalla.');
        }

        $fromCurrency = $this->currency->accountCurrency($from);
        $toCurrency = $this->currency->accountCurrency($to);
        $dateValue = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $arrivalMode = (string) ($data['arrival_mode'] ?? 'immediate');
        $arrivalBusinessDays = max(0, (int) ($data['arrival_business_days'] ?? 0));
        $arrivalDateValue = match ($arrivalMode) {
            'business_days' => app(TreasuryWalletTransferService::class)->addBusinessDays($dateValue, $arrivalBusinessDays),
            'received' => Carbon::parse((string) ($data['arrival_date'] ?? $dateValue->toDateString()))->startOfDay(),
            default => $dateValue->copy()->startOfDay(),
        };
        // Solo queda pendiente si la llegada todavía está en el futuro. Si se está
        // registrando una transferencia histórica, se acreditará en la fecha pasada elegida.
        $isDeferredArrival = $arrivalMode !== 'immediate' && $arrivalDateValue->gt(now()->startOfDay());

        // El dinero debe salir hoy o en una fecha pasada; nunca se registra salida futura.
        if ($dateValue->gt(now()->startOfDay())) {
            throw new TreasuryOperationException('La fecha de salida no puede ser futura. Si ya se hizo la transferencia, indica la fecha en que salió el dinero.');
        }

        if ($arrivalDateValue->lt($dateValue->copy()->startOfDay())) {
            throw new TreasuryOperationException('La fecha de llegada no puede ser anterior a la fecha de salida.');
        }

        // Periodo cerrado: la transferencia tampoco entra.
        app(TreasuryPeriodService::class)->ensureDateIsOpen($dateValue->toDateString());
        if ($isDeferredArrival) {
            app(TreasuryPeriodService::class)->ensureDateIsOpen($arrivalDateValue->toDateString());
        }

        if (! config('treasury.allow_future_dates', false) && $dateValue->isAfter(now()->startOfDay())) {
            throw new TreasuryOperationException('No se permiten transferencias con fecha futura.');
        }

        $rate = null;

        if ($fromCurrency !== $toCurrency) {
            $rate = isset($data['exchange_rate']) && (float) $data['exchange_rate'] > 0
                ? (float) $data['exchange_rate']
                : $this->currency->requireRate($fromCurrency, $toCurrency, $dateValue->toDateString());
        }

        $chargeOriginFee = (bool) ($data['charge_origin_fee'] ?? false);
        $preview = $this->preview(
            $amount,
            (float) $data['from_fixed_fee'],
            (float) $data['from_percent_fee'],
            (float) $data['to_fixed_fee'],
            (float) $data['to_percent_fee'],
            (bool) $data['own_account_itf_free'],
            $chargeOriginFee,
            $fromCurrency,
            $toCurrency,
            $rate,
        );

        // Lo que sale de la cuenta origen: monto + gastos del origen (comisión + ITF).
        $totalOut = round($amount + $preview['gastos_origen'], 2);

        if ($from->type !== TreasuryAccount::TYPE_CASH && config('treasury.block_negative_balance', true)) {
            $available = app(TreasuryLedgerService::class)->accountBalance($from, $dateValue->toDateString());

            if (round($available - $totalOut, 2) < 0) {
                throw TreasuryOperationException::negativeBalance(
                    $from->displayName(),
                    round($available - $totalOut, 2)
                );
            }
        }

        return DB::transaction(function () use (
            $from, $to, $amount, $dateValue, $arrivalDateValue, $arrivalMode,
            $arrivalBusinessDays, $isDeferredArrival, $data, $reference, $userId, $preview, $totalOut
        ) {
            // Se guarda la elección del par para proponerla en la siguiente transferencia
            TreasuryTransferProfile::updateOrCreate(
                ['from_account_id' => $from->id, 'to_account_id' => $to->id],
                [
                    'from_fixed_fee' => $data['from_fixed_fee'],
                    'from_percent_fee' => $data['from_percent_fee'],
                    'to_fixed_fee' => $data['to_fixed_fee'],
                    'to_percent_fee' => $data['to_percent_fee'],
                    'own_account_itf_free' => (bool) $data['own_account_itf_free'],
                ]
            );

            $transfer = TreasuryTransfer::create([
                'from_account_id' => $from->id,
                'to_account_id' => $to->id,
                'transfer_date' => $dateValue->toDateString(),
                'arrival_mode' => $arrivalMode,
                'arrival_date' => $arrivalDateValue->toDateString(),
                'arrival_business_days' => $arrivalBusinessDays,
                'arrival_status' => $isDeferredArrival ? 'pending' : 'received',
                'destination_arrived_at' => $isDeferredArrival ? null : now(),
                'arrival_error' => null,
                'amount' => $amount,
                'from_currency' => $preview['from_currency'],
                'to_currency' => $preview['to_currency'],
                'exchange_rate' => $preview['tipo_cambio'],
                'amount_destination' => $preview['neto_recibido'],
                'from_fixed_fee' => $data['charge_origin_fee'] ? $data['from_fixed_fee'] : 0,
                'from_percent_fee' => $data['charge_origin_fee'] ? $data['from_percent_fee'] : 0,
                'to_fixed_fee' => $data['to_fixed_fee'],
                'to_percent_fee' => $data['to_percent_fee'],
                'from_fee_amount' => $preview['comision_origen'],
                'from_fee_igv' => $preview['igv_origen'],
                'to_fee_amount' => $preview['comision_destino'],
                'to_fee_igv' => $preview['igv_destino'],
                'itf_applies' => ! $data['own_account_itf_free'],
                'itf_amount' => $preview['itf'],
                'net_received' => $preview['neto_recibido'],
                'reference' => $reference,
                'user_id' => $userId,
            ]);

            $amountBaseOut = $preview['from_currency'] === 'PEN'
                ? $totalOut
                : $this->currency->toBase($totalOut, $preview['from_currency'], $dateValue->toDateString());

            $ledger = app(TreasuryLedgerService::class);
            $feeCategoryId = $ledger->systemCategoryId('Comisión/mantenimiento bancario');
            $itfCategoryId = $ledger->systemCategoryId('ITF');

            // Salida desde el origen: solo el monto transferido. Los gastos van aparte.
            TreasuryTransaction::create([
                'treasury_account_id' => $from->id,
                'transaction_date' => $dateValue->toDateString(),
                // La hora de la transferencia acompaña a la fecha en el libro.
                'transaction_time' => $dateValue->isToday() ? now()->format('H:i:s') : null,
                'type' => TreasuryTransaction::TYPE_EXPENSE,
                'treasury_category_id' => null,
                'origin_type' => 'treasury_transfer',
                'origin_id' => $transfer->id,
                'transfer_id' => $transfer->id,
                'amount' => round($amount, 2),
                'currency' => $preview['from_currency'],
                'exchange_rate' => $preview['tipo_cambio'],
                'amount_base' => $preview['from_currency'] === 'PEN'
                    ? round($amount, 2)
                    : $this->currency->toBase($amount, $preview['from_currency'], $dateValue->toDateString()),
                'reference' => $reference,
                'description' => 'Transferencia a ' . $to->displayName(),
                'source' => TreasuryTransaction::SOURCE_MANUAL,
                'user_id' => $userId,
            ]);

            // Comisión del origen: un egreso propio del gasto, sin IGV.
            if ($preview['gastos_origen'] - $preview['itf'] > 0) {
                $feeTotal = round($preview['comision_origen'], 2);

                TreasuryTransaction::create([
                    'treasury_account_id' => $from->id,
                    'transaction_date' => $dateValue->toDateString(),
                    // La hora de la transferencia acompaña a la fecha en el libro.
                    'transaction_time' => $dateValue->isToday() ? now()->format('H:i:s') : null,
                    'type' => TreasuryTransaction::TYPE_EXPENSE,
                    'treasury_category_id' => $feeCategoryId,
                    'origin_type' => 'treasury_transfer_fee',
                    'origin_id' => $transfer->id,
                    'transfer_id' => $transfer->id,
                    'amount' => $feeTotal,
                    'currency' => $preview['from_currency'],
                    'exchange_rate' => $preview['tipo_cambio'],
                    'amount_base' => $preview['from_currency'] === 'PEN'
                        ? $feeTotal
                        : $this->currency->toBase($feeTotal, $preview['from_currency'], $dateValue->toDateString()),
                    'fee_amount' => $preview['comision_origen'],
                    'igv_amount' => 0,
                    'reference' => $reference,
                    'description' => 'Comisión de transferencia a ' . $to->displayName(),
                    'source' => TreasuryTransaction::SOURCE_MANUAL,
                    'user_id' => $userId,
                ]);
            }

            // ITF: gasto tributario del origen, con su propia categoría.
            if ($preview['itf'] > 0) {
                TreasuryTransaction::create([
                    'treasury_account_id' => $from->id,
                    'transaction_date' => $dateValue->toDateString(),
                    // La hora de la transferencia acompaña a la fecha en el libro.
                    'transaction_time' => $dateValue->isToday() ? now()->format('H:i:s') : null,
                    'type' => TreasuryTransaction::TYPE_EXPENSE,
                    'treasury_category_id' => $itfCategoryId,
                    'origin_type' => 'treasury_transfer_itf',
                    'origin_id' => $transfer->id,
                    'transfer_id' => $transfer->id,
                    'amount' => $preview['itf'],
                    'currency' => $preview['from_currency'],
                    'exchange_rate' => $preview['tipo_cambio'],
                    'amount_base' => $preview['from_currency'] === 'PEN'
                        ? $preview['itf']
                        : $this->currency->toBase($preview['itf'], $preview['from_currency'], $dateValue->toDateString()),
                    'itf_amount' => $preview['itf'],
                    'reference' => $reference,
                    'description' => 'ITF de transferencia a ' . $to->displayName(),
                    'source' => TreasuryTransaction::SOURCE_MANUAL,
                    'user_id' => $userId,
                ]);
            }

            // El abono destino y su comisión se crean ahora si ya llegó; en caso
            // contrario los registra el proceso programado al llegar la fecha.
            if (! $isDeferredArrival) {
                $this->registerDestinationArrival($transfer, $arrivalDateValue, $userId);
            }

            $this->audit->log('transfer', $transfer->id, 'created', [], [
                'from' => $from->displayName(),
                'to' => $to->displayName(),
                'amount' => $amount,
                'from_currency' => $preview['from_currency'],
                'to_currency' => $preview['to_currency'],
                'destination_amount' => $preview['neto_recibido'],
                'arrival_date' => $arrivalDateValue->toDateString(),
                'arrival_status' => $transfer->arrival_status,
            ]);

            return $transfer;
        });
    }

    /**
     * Registra el abono al destino y la comisión al momento en que llega el dinero.
     */
    private function registerDestinationArrival(
        TreasuryTransfer $transfer,
        Carbon $arrivalDate,
        ?int $userId,
    ): void {
        $transfer->loadMissing('fromAccount', 'toAccount');
        $to = $transfer->toAccount;

        if (! $to || ! $to->status) {
            throw new TreasuryOperationException('La cuenta destino no está activa para recibir la transferencia.');
        }

        $arrivalDate = $arrivalDate->copy()->startOfDay();
        app(TreasuryPeriodService::class)->ensureDateIsOpen($arrivalDate->toDateString());

        $currency = strtoupper((string) ($transfer->to_currency ?: 'PEN'));

        // El ingreso es el neto que recibe el destino más la comisión descontada;
        // esa comisión se registra después como egreso aparte.
        $fee = round((float) $transfer->to_fee_amount + (float) $transfer->to_fee_igv, 2);
        $amount = round((float) ($transfer->amount_destination ?? $transfer->net_received) + $fee, 2);
        $amountBase = $currency === 'PEN'
            ? $amount
            : $this->currency->toBase($amount, $currency, $arrivalDate->toDateString());

        // Idempotencia: si el abono ya está en el libro, no se duplica.
        $alreadyBooked = TreasuryTransaction::query()
            ->where('transfer_id', $transfer->id)
            ->where('treasury_account_id', $to->id)
            ->where('origin_type', 'treasury_transfer')
            ->whereNull('voided_at')
            ->exists();

        if ($alreadyBooked) {
            $transfer->forceFill([
                'arrival_status' => 'received',
                'destination_arrived_at' => $transfer->destination_arrived_at ?: now(),
                'arrival_error' => null,
            ])->save();

            return;
        }

        TreasuryTransaction::create([
            'treasury_account_id' => $to->id,
            'transaction_date' => $arrivalDate->toDateString(),
            'transaction_time' => $arrivalDate->isToday() ? now()->format('H:i:s') : null,
            'type' => TreasuryTransaction::TYPE_INCOME,
            'origin_type' => 'treasury_transfer',
            'origin_id' => $transfer->id,
            'transfer_id' => $transfer->id,
            'amount' => $amount,
            'currency' => $currency,
            'exchange_rate' => $transfer->exchange_rate,
            'amount_base' => $amountBase,
            'reference' => $transfer->reference,
            'description' => 'Transferencia desde ' . ($transfer->fromAccount?->displayName() ?? 'cuenta origen'),
            'source' => TreasuryTransaction::SOURCE_MANUAL,
            'user_id' => $userId,
        ]);

        if ($fee > 0) {
            $feeBase = $currency === 'PEN'
                ? $fee
                : $this->currency->toBase($fee, $currency, $arrivalDate->toDateString());

            TreasuryTransaction::create([
                'treasury_account_id' => $to->id,
                'transaction_date' => $arrivalDate->toDateString(),
                'transaction_time' => $arrivalDate->isToday() ? now()->format('H:i:s') : null,
                'type' => TreasuryTransaction::TYPE_EXPENSE,
                'treasury_category_id' => app(TreasuryLedgerService::class)
                    ->systemCategoryId('Comisión/mantenimiento bancario'),
                'origin_type' => 'treasury_transfer_fee',
                'origin_id' => $transfer->id,
                'transfer_id' => $transfer->id,
                'amount' => $fee,
                'currency' => $currency,
                'exchange_rate' => $transfer->exchange_rate,
                'amount_base' => $feeBase,
                'fee_amount' => $transfer->to_fee_amount,
                'igv_amount' => $transfer->to_fee_igv,
                'reference' => $transfer->reference,
                'description' => 'Comisión de recepción desde ' . ($transfer->fromAccount?->displayName() ?? 'cuenta origen'),
                'source' => TreasuryTransaction::SOURCE_MANUAL,
                'user_id' => $userId,
            ]);
        }

        $transfer->forceFill([
            'arrival_status' => 'received',
            'destination_arrived_at' => now(),
            'arrival_error' => null,
        ])->save();
    }

    /**
     * Procesa abonos al destino cuya fecha programada ya llegó.
     * Cada transferencia se procesa en su propia transacción para permitir reintentos.
     *
     * @return array{processed:int,failed:int}
     */
    public function processDueArrivals(int $limit = 200): array
    {
        $transfers = TreasuryTransfer::query()
            ->whereIn('arrival_status', ['pending', 'failed'])
            ->whereNull('voided_at')
            ->whereDate('arrival_date', '<=', today()->toDateString())
            ->orderBy('arrival_date')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        $result = ['processed' => 0, 'failed' => 0];

        foreach ($transfers as $transfer) {
            try {
                $processed = DB::transaction(function () use ($transfer): bool {
                    $locked = TreasuryTransfer::query()->lockForUpdate()->find($transfer->id);

                    if (! $locked || ! in_array($locked->arrival_status, ['pending', 'failed'], true) || $locked->voided_at) {
                        return false;
                    }

                    $this->registerDestinationArrival(
                        $locked,
                        Carbon::parse($locked->arrival_date),
                        $locked->user_id,
                    );

                    return true;
                });

                if ($processed) {
                    $result['processed']++;
                }
            } catch (\Throwable $e) {
                $transfer->forceFill([
                    'arrival_status' => 'failed',
                    'arrival_error' => mb_substr($e->getMessage(), 0, 1000),
                ])->save();
                $result['failed']++;
            }
        }

        return $result;
    }

    /**
     * Anula una transferencia completa: los dos movimientos y la cabecera.
     * No se borra nada; si alguna pata está conciliada, no se permite.
     */
    public function void(TreasuryTransfer $transfer, ?int $userId = null): bool
    {
        if ($transfer->voided_at) {
            return true;
        }

        return DB::transaction(function () use ($transfer, $userId) {
            $transfer = TreasuryTransfer::query()->lockForUpdate()->findOrFail($transfer->id);

            if ($transfer->voided_at) {
                return true;
            }

            $transactions = TreasuryTransaction::query()
                ->where('transfer_id', $transfer->id)
                ->whereNull('voided_at')
                ->get();

            foreach ($transactions as $transaction) {
                if ($transaction->isLocked()) {
                    throw TreasuryOperationException::reconciled();
                }

                $transaction->void($userId);
            }

            $transfer->voided_at = now();
            $transfer->voided_by = $userId;
            $transfer->save();

            $transfer->forceFill(['arrival_status' => 'cancelled'])->save();

            $this->audit->log('transfer', $transfer->id, 'voided', [], [
                'transactions' => $transactions->pluck('id')->all(),
            ]);

            return true;
        });
    }
}
