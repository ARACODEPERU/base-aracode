<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * API Keys de los agentes especializados de OpenAI (IA-00018 a IA-00020).
 *
 * Cada agente puede usar su propia clave. Si una clave queda vacía, el
 * servicio usa la clave general de OpenAI (IA-00001). Son las mismas filas de
 * la tabla `parameters`, así que se editan en Parámetros y en IA →
 * Configuración. Nunca se pisa un valor que el administrador ya haya guardado.
 */
return new class extends Migration
{
    private const PARAMETERS = [
        'IA-00018' => [
            'description' => 'API Key de OpenAI del Agente contable (si queda vacía se usa la clave general)',
            'control_type' => 'pwd',
            'json_query_data' => null,
            'value' => null,
        ],
        'IA-00019' => [
            'description' => 'API Key de OpenAI del Agente tributario (si queda vacía se usa la clave general)',
            'control_type' => 'pwd',
            'json_query_data' => null,
            'value' => null,
        ],
        'IA-00020' => [
            'description' => 'API Key de OpenAI del Agente laboral (si queda vacía se usa la clave general)',
            'control_type' => 'pwd',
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
