<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PARAMETER_CODE = 'PC00002';

    private const DESCRIPTION = 'Animación de espera en el chat de agentes especializados';

    /**
     * Agrega la opción de animación del chat con los agentes especializados.
     */
    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        $options = [
            ['value' => 'puntos', 'label' => 'Puntos progresivos'],
            ['value' => 'rebote', 'label' => 'Puntos con rebote'],
            ['value' => 'onda', 'label' => 'Barras en onda'],
            ['value' => 'cursor', 'label' => 'Texto con cursor'],
            ['value' => 'pulso', 'label' => 'Puntos con pulso'],
        ];

        $parameter = Parameter::where('parameter_code', self::PARAMETER_CODE)->first();

        if ($parameter) {
            if (trim((string) $parameter->description) === '') {
                $parameter->update(['description' => self::DESCRIPTION]);
            }

            return;
        }

        Parameter::create([
            'parameter_code' => self::PARAMETER_CODE,
            'description' => self::DESCRIPTION,
            'control_type' => 'sa',
            'json_query_data' => json_encode($options, JSON_UNESCAPED_UNICODE),
            'value_default' => 'puntos',
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        Parameter::where('parameter_code', self::PARAMETER_CODE)
            ->where('description', self::DESCRIPTION)
            ->delete();
    }
};
