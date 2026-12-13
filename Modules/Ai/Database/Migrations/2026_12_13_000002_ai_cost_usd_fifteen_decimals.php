<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda el costo de cada consulta con 15 decimales.
 *
 * 8 decimales todavía no alcanzaban para medir consultas muy cortas: el costo
 * de cada fila y el total del consumo se perdían. La columna pasa a 20,15
 * (5 dígitos enteros y 15 decimales).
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
                $table->decimal('cost_usd', 20, 15)->default(0)->change();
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
                $table->decimal('cost_usd', 16, 8)->default(0)->change();
            });
        }
    }
};
