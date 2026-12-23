<?php

namespace Modules\Treasury\Entities;

use App\Models\Bank;
use App\Models\BankAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proveedor de pagos y compras. No existía en el proyecto (el módulo Purchases
 * es un esqueleto), así que vive dentro de Tesorería.
 */
class TreasurySupplier extends Model
{
    protected $fillable = [
        'doc_type',
        'doc_number',
        'name',
        'trade_name',
        'email',
        'phone',
        'address',
        'payment_terms_days',
        'bank_id',
        'bank_account_number',
        'bank_cci',
        'bank_account_id',
        'notes',
        'status',
    ];

    protected $casts = [
        'payment_terms_days' => 'integer',
        'status' => 'boolean',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /** Nombre del banco del proveedor (propio o heredado de la cuenta antigua). */
    public function bankName(): ?string
    {
        $name = $this->bank?->short_name ?: $this->bank?->full_name;

        return $name ?: $this->bankAccount?->bank?->short_name;
    }

    /** Número de cuenta del proveedor (propio o heredado de la cuenta antigua). */
    public function accountNumber(): ?string
    {
        return $this->bank_account_number ?: $this->bankAccount?->number;
    }

    /** CCI de la cuenta del proveedor (propio o heredado de la cuenta antigua). */
    public function cci(): ?string
    {
        return $this->bank_cci ?: $this->bankAccount?->cci;
    }

    /** "Banco · cuenta · CCI" para tablas y detalle de movimientos. */
    public function bankAccountLabel(): ?string
    {
        $label = implode(' · ', array_filter([$this->bankName(), $this->accountNumber()]));
        $cci = $this->cci();

        if ($label === '' && ! $cci) {
            return null;
        }

        return trim($label . ($cci ? ' · CCI ' . $cci : ''));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(TreasuryPaymentOrder::class, 'supplier_id');
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(TreasuryRecurringExpense::class, 'supplier_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function documentLabel(): string
    {
        return trim(($this->doc_type ?: '') . ' ' . ($this->doc_number ?: ''));
    }
}
