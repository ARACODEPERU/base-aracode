<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * IDs de los agentes especializados de OpenAI (IA-00015 a IA-00017).
 *
 * Los tres agentes usan la misma API Key de OpenAI (IA-00001): aquí solo se
 * guarda el ID de cada agente de la Agents API. Son las mismas filas de la
 * tabla `parameters`, así que se editan en Parámetros y en IA → Configuración.
 * Nunca se pisa un valor que el administrador ya haya guardado.
 */
return new class extends Migration
{
    private const PARAMETERS = [
        'IA-00015' => [
            'description' => 'ID del agente de OpenAI del Agente contable (Agents API, por ejemplo agent_...)',
            'control_type' => 'tx',
            'json_query_data' => null,
            'value' => null,
        ],
        'IA-00016' => [
            'description' => 'ID del agente de OpenAI del Agente tributario (Agents API, por ejemplo agent_...)',
            'control_type' => 'tx',
            'json_query_data' => null,
            'value' => null,
        ],
        'IA-00017' => [
            'description' => 'ID del agente de OpenAI del Agente laboral (Agents API, por ejemplo agent_...)',
            'control_type' => 'tx',
            'json_query_data' => null,
            'value' => null,
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        foreach (self::PARAMETERS as $code => $attributes) {
            $parameter = Parameter::firstOrNew(['parameter_code' => $code]);

            $parameter->fill([
                'description' => $attributes['description'],
                'control_type' => $attributes['control_type'],
                'json_query_data' => $attributes['json_query_data'],
            ]);

            if (! $parameter->exists) {
                $parameter->value_default = $attributes['value'];
            }

            $parameter->save();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        Parameter::whereIn('parameter_code', array_keys(self::PARAMETERS))->delete();
    }
};
