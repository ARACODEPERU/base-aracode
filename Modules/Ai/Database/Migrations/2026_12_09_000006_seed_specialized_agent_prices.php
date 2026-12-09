<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tarifas de los agentes especializados en IA → Precios.
 *
 * Se crean con entrada y salida en 0 para que el administrador escriba el
 * precio real. Mientras el precio sea 0, el costo registrado es 0. Una tarifa
 * que ya existe no se sobrescribe.
 */
return new class extends Migration
{
    private const AGENTS = ['Agente contable', 'Agente tributario', 'Agente laboral'];

    public function up(): void
    {
        if (! Schema::hasTable('ai_model_prices')) {
            return;
        }

        foreach (self::AGENTS as $agent) {
            $exists = DB::table('ai_model_prices')
                ->where('provider', 'openai')
                ->where('model', $agent)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('ai_model_prices')->insert([
                'provider' => 'openai',
                'model' => $agent,
                'input_price_per_million' => 0,
                'output_price_per_million' => 0,
                'currency' => 'USD',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_model_prices')) {
            return;
        }

        DB::table('ai_model_prices')
            ->where('provider', 'openai')
            ->whereIn('model', self::AGENTS)
            ->delete();
    }
};
