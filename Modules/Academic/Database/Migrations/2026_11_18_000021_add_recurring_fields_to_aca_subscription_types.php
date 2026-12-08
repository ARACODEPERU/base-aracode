<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flags de recurrencia por plan de suscripción.
 *
 * Los planes existentes quedan en false: la venta de un solo periodo sigue
 * funcionando igual y la recurrencia se habilita plan por plan.
 *
 * Idempotente: cada columna y el índice único se agregan solo si faltan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aca_subscription_types')) {
            return;
        }

        if (! Schema::hasColumn('aca_subscription_types', 'recurring_enabled')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->boolean('recurring_enabled')
                    ->default(false)
                    ->after('period')
                    ->comment('Cobra automáticamente cada periodo con MercadoPago');
            });
        }

        if (! Schema::hasColumn('aca_subscription_types', 'mercadopago_plan_id')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->string('mercadopago_plan_id', 64)
                    ->nullable()
                    ->unique()
                    ->after('recurring_enabled')
                    ->comment('Plan de suscripción (preapproval_plan) en MercadoPago');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('aca_subscription_types')) {
            return;
        }

        $indexExists = DB::select(
            "SHOW INDEX FROM aca_subscription_types WHERE Key_name = 'aca_subscription_types_mercadopago_plan_id_unique'"
        );

        if (count($indexExists) > 0) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->dropUnique(['mercadopago_plan_id']);
            });
        }

        if (Schema::hasColumn('aca_subscription_types', 'recurring_enabled')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->dropColumn('recurring_enabled');
            });
        }

        if (Schema::hasColumn('aca_subscription_types', 'mercadopago_plan_id')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->dropColumn('mercadopago_plan_id');
            });
        }
    }
};
