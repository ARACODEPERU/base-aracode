<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trazabilidad de los cobros mensuales de una suscripción.
 *
 * Cada cobro autorizado por MercadoPago queda como un pago más del alumno, con
 * su referencia para no duplicar el ingreso ni el comprobante.
 *
 * Idempotente: cada columna se agrega solo si falta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aca_subscription_payments')) {
            return;
        }

        Schema::table('aca_subscription_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('aca_subscription_payments', 'authorized_payment_id')) {
                $table->string('authorized_payment_id', 64)
                    ->nullable()
                    ->unique()
                    ->after('amount')
                    ->comment('Id del cobro autorizado (invoice) en MercadoPago');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'payment_id')) {
                $table->string('payment_id', 64)
                    ->nullable()
                    ->after('authorized_payment_id')
                    ->comment('Id del pago de MercadoPago asociado al cobro');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'preapproval_id')) {
                $table->string('preapproval_id', 64)
                    ->nullable()
                    ->index()
                    ->after('payment_id')
                    ->comment('Suscripción recurrente que originó el cobro');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'status')) {
                $table->string('status', 20)
                    ->nullable()
                    ->after('preapproval_id')
                    ->comment('Estado del cobro en MercadoPago');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'source')) {
                $table->string('source', 20)
                    ->default('manual')
                    ->after('status')
                    ->comment('manual o recurring');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'paid_at')) {
                $table->timestamp('paid_at')
                    ->nullable()
                    ->after('source')
                    ->comment('Fecha de acreditación del cobro');
            }

            if (! Schema::hasColumn('aca_subscription_payments', 'mercadopago_event_id')) {
                $table->unsignedBigInteger('mercadopago_event_id')
                    ->nullable()
                    ->after('paid_at')
                    ->comment('Notificación que originó el registro');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('aca_subscription_payments')) {
            return;
        }

        Schema::table('aca_subscription_payments', function (Blueprint $table) {
            if (Schema::hasColumn('aca_subscription_payments', 'authorized_payment_id')) {
                $table->dropUnique(['authorized_payment_id']);
            }

            if (Schema::hasColumn('aca_subscription_payments', 'preapproval_id')) {
                $table->dropIndex(['preapproval_id']);
            }

            foreach ([
                'authorized_payment_id',
                'payment_id',
                'preapproval_id',
                'status',
                'source',
                'paid_at',
                'mercadopago_event_id',
            ] as $column) {
                if (Schema::hasColumn('aca_subscription_payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
