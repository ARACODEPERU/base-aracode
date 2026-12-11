<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Visibilidad pública de los tipos de suscripción.
 *
 * La columna nace en true y la migración deja públicos todos los planes que ya
 * existen. Después, cada plan puede ocultarse desde su edición: deja de salir
 * en las páginas públicas y no se puede comprar como opción, pero sigue
 * disponible para negociaciones y matrículas del personal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aca_subscription_types')) {
            return;
        }

        if (! Schema::hasColumn('aca_subscription_types', 'show_public')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->boolean('show_public')
                    ->default(true)
                    ->after('status')
                    ->comment('Mostrar el plan en las páginas públicas de suscripciones');
            });

            // Los planes existentes quedan visibles al público.
            DB::table('aca_subscription_types')->update(['show_public' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aca_subscription_types')
            && Schema::hasColumn('aca_subscription_types', 'show_public')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->dropColumn('show_public');
            });
        }
    }
};
