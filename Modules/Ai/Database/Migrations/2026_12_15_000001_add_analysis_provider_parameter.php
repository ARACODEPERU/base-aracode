<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Proveedor de IA para el análisis de imágenes y documentos (IA-00025).
 *
 * Se crea con el mismo proveedor general que ya estaba configurado para no
 * cambiar el comportamiento de las instalaciones existentes. Después se puede
 * elegir OpenAI, Gemini o DeepSeek en IA → Configuración y en Salud →
 * Configuración IA.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        $parameter = Parameter::firstOrNew(['parameter_code' => 'IA-00025']);

        if ($parameter->exists) {
            return;
        }

        $general = trim((string) Parameter::query()
            ->where('parameter_code', 'IA-00002')
            ->value('value_default'));

        $parameter->fill([
            'description' => 'Proveedor para el análisis de imágenes y documentos (1 OpenAI, 2 Gemini, 3 DeepSeek)',
            'control_type' => 'tx',
            'json_query_data' => null,
            'value_default' => in_array($general, ['1', '2'], true) ? $general : '2',
        ]);

        $parameter->save();
    }

    public function down(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        Parameter::where('parameter_code', 'IA-00025')->delete();
    }
};
