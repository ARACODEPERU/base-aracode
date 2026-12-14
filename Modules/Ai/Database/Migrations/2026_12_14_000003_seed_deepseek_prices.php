<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\Ai\Entities\AiModelPrice;
use Modules\Ai\Support\AiPricing;

/**
 * Tarifas de DeepSeek en IA → Precios.
 *
 * Hasta ahora DeepSeek solo tenía la tarifa de respaldo del archivo de
 * configuración: el costo se calculaba bien, pero no se veía en la pantalla
 * de precios. Se cargan las tarifas estándar (horario pico) para que el
 * administrador las vea y pueda editarlas. Nunca se pisa una fila que ya
 * exista.
 */
return new class extends Migration
{
    private const PRECIOS = [
        'deepseek-flash' => ['input' => 0.30, 'output' => 1.20],
        'deepseek-v4-pro' => ['input' => 1.32, 'output' => 3.96],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ai_model_prices')) {
            return;
        }

        foreach (self::PRECIOS as $modelo => $precio) {
            AiModelPrice::query()->firstOrCreate(
                ['provider' => 'deepseek', 'model' => $modelo],
                [
                    'input_price_per_million' => $precio['input'],
                    'output_price_per_million' => $precio['output'],
                    'currency' => 'USD',
                    'active' => true,
                ]
            );
        }

        // Las tarifas se leen con caché: se limpia para que las filas nuevas
        // se usen de inmediato.
        AiPricing::flush();
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_model_prices')) {
            return;
        }

        AiModelPrice::query()
            ->where('provider', 'deepseek')
            ->whereIn('model', array_keys(self::PRECIOS))
            ->delete();
    }
};
