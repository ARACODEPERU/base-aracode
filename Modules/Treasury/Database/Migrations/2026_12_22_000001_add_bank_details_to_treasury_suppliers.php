<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cuenta bancaria propia del proveedor: banco, número de cuenta y CCI.
 *
 * Antes el proveedor elegía una cuenta de la empresa (bank_accounts). Ahora
 * guarda sus propios datos para incluirlos en los pagos y en el archivo del
 * banco, y para mostrarlos en los movimientos. Es idempotente y conserva los
 * datos anteriores copiándolos a las columnas nuevas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('treasury_suppliers')) {
            return;
        }

        Schema::table('treasury_suppliers', function (Blueprint $table) {
            if (! Schema::hasColumn('treasury_suppliers', 'bank_id')) {
                $table->unsignedBigInteger('bank_id')->nullable()->after('payment_terms_days')
                    ->comment('Banco de la cuenta del proveedor');
            }

            if (! Schema::hasColumn('treasury_suppliers', 'bank_account_number')) {
                $table->string('bank_account_number', 40)->nullable()->after('bank_id')
                    ->comment('Número de cuenta del proveedor');
            }

            if (! Schema::hasColumn('treasury_suppliers', 'bank_cci')) {
                $table->string('bank_cci', 40)->nullable()->after('bank_account_number')
                    ->comment('CCI de la cuenta del proveedor');
            }
        });

        // Copia la cuenta de la empresa que tuvieran los proveedores ya guardados.
        if (Schema::hasTable('bank_accounts')) {
            $rows = DB::table('treasury_suppliers')
                ->whereNotNull('bank_account_id')
                ->get(['id', 'bank_account_id', 'bank_id', 'bank_account_number', 'bank_cci']);

            foreach ($rows as $row) {
                if ($row->bank_id || $row->bank_account_number || $row->bank_cci) {
                    continue;
                }

                $account = DB::table('bank_accounts')->where('id', $row->bank_account_id)->first();

                if (! $account) {
                    continue;
                }

                DB::table('treasury_suppliers')->where('id', $row->id)->update([
                    'bank_id' => $account->bank_id ?? null,
                    'bank_account_number' => $account->number ?? null,
                    'bank_cci' => $account->cci ?? null,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Migración aditiva: no se borran los datos bancarios del proveedor.
    }
};
