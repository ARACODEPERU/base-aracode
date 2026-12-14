<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros de DeepSeek y del dictado por voz (IA-00021 a IA-00024).
 *
 * Son las mismas filas de la tabla `parameters`, así que se editan en
 * Parámetros del sistema, en IA → Configuración y en Salud → Configuración IA.
 * Nunca se pisa un valor que el administrador ya haya guardado.
 */
return new class extends Migration
{
    private const PARAMETERS = [
        'IA-00021' => [
            'description' => 'API Key de DeepSeek para el dictado por voz',
            'control_type' => 'pwd',
            'value' => null,
        ],
        'IA-00022' => [
            'description' => 'Modelo de texto de DeepSeek que ordena el dictado (por ejemplo deepseek-flash)',
            'control_type' => 'tx',
            'value' => 'deepseek-flash',
        ],
        'IA-00023' => [
            'description' => 'URL base de la API de DeepSeek',
            'control_type' => 'tx',
            'value' => 'https://api.deepseek.com',
        ],
        'IA-00024' => [
            'description' => 'Proveedor del dictado por voz (1 OpenAI, 2 DeepSeek)',
            'control_type' => 'tx',
            'value' => '1',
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
                'json_query_data' => null,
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
