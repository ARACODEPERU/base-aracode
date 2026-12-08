<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marcas de notificación de los cobros recurrentes.
 *
 * Evitan repetir el correo cuando MercadoPago reenvía la misma notificación o
 * el webhook se reintenta; un cobro exitoso limpia las marcas de fallo para
 * que el siguiente incidente vuelva a avisarse.
 *
 * Idempotente: cada columna se agrega solo si falta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aca_subscription_preapprovals')) {
            Schema::table('aca_subscription_preapprovals', function (Blueprint $table) {
                if (! Schema::hasColumn('aca_subscription_preapprovals', 'first_failure_notified_at')) {
                    $table->timestamp('first_failure_notified_at')
                        ->nullable()
                        ->after('last_synced_at')
                        ->comment('Correo del primer intento de cobro fallido');
                }

                if (! Schema::hasColumn('aca_subscription_preapprovals', 'grace_expired_notified_at')) {
                    $table->timestamp('grace_expired_notified_at')
                        ->nullable()
                        ->after('first_failure_notified_at')
                        ->comment('Correo de suspensión al terminar los días de gracia');
                }
            });
        }

        if (Schema::hasTable('aca_subscription_payments') && ! Schema::hasColumn('aca_subscription_payments', 'renewal_notified_at')) {
            Schema::table('aca_subscription_payments', function (Blueprint $table) {
                $table->timestamp('renewal_notified_at')
                    ->nullable()
                    ->after('paid_at')
                    ->comment('Correo de renovación enviado por este cobro');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aca_subscription_payments') && Schema::hasColumn('aca_subscription_payments', 'renewal_notified_at')) {
            Schema::table('aca_subscription_payments', function (Blueprint $table) {
                $table->dropColumn('renewal_notified_at');
            });
        }

        if (! Schema::hasTable('aca_subscription_preapprovals')) {
            return;
        }

        Schema::table('aca_subscription_preapprovals', function (Blueprint $table) {
            if (Schema::hasColumn('aca_subscription_preapprovals', 'first_failure_notified_at')) {
                $table->dropColumn('first_failure_notified_at');
            }

            if (Schema::hasColumn('aca_subscription_preapprovals', 'grace_expired_notified_at')) {
                $table->dropColumn('grace_expired_notified_at');
            }
        });
    }
};
