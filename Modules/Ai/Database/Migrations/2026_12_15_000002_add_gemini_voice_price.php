<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\Ai\Entities\AiSpeechPrice;
use Modules\Ai\Support\AiPricing;

/**
 * Tarifa de voz de Gemini en IA → Precios.
 *
 * Gemini cobra el audio por tokens (32 tokens por segundo). La pantalla de
 * precios trabaja por minuto, así que se carga una tarifa estimada y editable:
 * costo real 0.0012 USD/min y precio al usuario 0.003 USD/min. Si la fila ya
 * existe, no se pisa lo que el administrador haya guardado.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_speech_prices')) {
            return;
        }

        AiSpeechPrice::query()->firstOrCreate(
            ['provider' => 'gemini', 'model' => 'gemini-2.5-flash'],
            [
                'price_per_minute' => 0.0012,
                'sale_price_per_minute' => 0.003,
                'currency' => 'USD',
                'active' => true,
            ]
        );

        AiPricing::flush();
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_speech_prices')) {
            return;
        }

        AiSpeechPrice::query()
            ->where('provider', 'gemini')
            ->where('model', 'gemini-2.5-flash')
            ->delete();

        AiPricing::flush();
    }
};
