<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Precios editables de transcripción de voz (dólares por minuto de audio).
 *
 * Antes las tarifas de audio vivían solo en la configuración y la pantalla de
 * precios las mostraba sin poder editarlas. Ahora se guardan aquí, igual que
 * los precios de los modelos de lenguaje, para que el administrador pueda
 * cambiarlas y cobrar el costo real al usuario final.
 *
 * La configuración `ai.speech_prices` queda como respaldo cuando el modelo no
 * tiene fila activa.
 */
return new class extends Migration
{
    /**
     * Tarifas iniciales tomadas de la configuración del sistema.
     */
    private const DEFAULTS = [
        ['provider' => 'openai', 'model' => 'gpt-4o-mini-transcribe', 'per_minute' => 0.003],
        ['provider' => 'openai', 'model' => 'gpt-4o-transcribe', 'per_minute' => 0.006],
        ['provider' => 'openai', 'model' => 'whisper-1', 'per_minute' => 0.006],
        // DeepSeek cobra por segundo de audio: 0.116 USD por minuto.
        ['provider' => 'deepseek', 'model' => 'deepseek-asr', 'per_minute' => 0.116 / 60],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ai_speech_prices')) {
            Schema::create('ai_speech_prices', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 20);
                $table->string('model', 100);
                $table->decimal('price_per_minute', 12, 8)->default(0);
                $table->string('currency', 3)->default('USD');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['provider', 'model']);
            });
        }

        foreach (self::DEFAULTS as $price) {
            DB::table('ai_speech_prices')->updateOrInsert(
                ['provider' => $price['provider'], 'model' => $price['model']],
                [
                    'price_per_minute' => $price['per_minute'],
                    'currency' => 'USD',
                    'active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_speech_prices');
    }
};
