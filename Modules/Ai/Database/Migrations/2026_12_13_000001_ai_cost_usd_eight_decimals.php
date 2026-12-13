<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda el costo de cada consulta con 8 decimales.
 *
 * Las consultas cortas cuestan menos de 0.000001 USD; con 6 decimales el
 * costo quedaba en cero y el total del consumo también.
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
                $table->decimal('cost_usd', 16, 8)->default(0)->change();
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
                $table->decimal('cost_usd', 12, 6)->default(0)->change();
            });
        }
    }
};
