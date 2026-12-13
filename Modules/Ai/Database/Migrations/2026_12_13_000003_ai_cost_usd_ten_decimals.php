<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Deja el costo de cada consulta en 10 decimales.
 *
 * Sustituye la columna de 15 decimales: 10 alcanzan para medir las consultas
 * cortas y la tabla se lee mejor. La columna pasa a 20,10 (10 dígitos enteros
 * y 10 decimales).
 */
return new class extends Migration
{
    private const TABLAS = ['ai_usages', 'ai_agent_queries'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            Schema::table($tabla, function ($table) {
                $table->decimal('cost_usd', 20, 10)->default(0)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            Schema::table($tabla, function ($table) {
                $table->decimal('cost_usd', 20, 15)->default(0)->change();
            });
        }
    }
};
