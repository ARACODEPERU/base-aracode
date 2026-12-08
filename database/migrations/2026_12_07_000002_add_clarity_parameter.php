<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Parametro P000037: Microsoft Clarity.
 *
 * Se crea vacio porque el proyecto de Clarity necesita el ID del sitio. Al
 * pegar el snippet oficial (https://clarity.microsoft.com, Settings > Setup),
 * el gestor de consentimiento lo carga solo si el visitante acepta cookies
 * analiticas. La numeracion continua la serie P0000xx.
 */
return new class extends Migration
{
    private const CODE = 'P000037';

    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        if (Parameter::where('parameter_code', self::CODE)->exists()) {
            return;
        }

        Parameter::create([
            'parameter_code' => self::CODE,
            'description' => 'Microsoft Clarity (grabaciones de sesion y mapas de calor). Se carga solo si el visitante acepta cookies analiticas. Pega el snippet completo de clarity.microsoft.com (Settings > Setup) con tu ID de proyecto. El contenido de formularios, carrito, inscripcion y aula virtual se enmascara con data-clarity-mask.',
            'control_type' => 'tx',
            'json_query_data' => null,
            'value_default' => '',
        ]);
    }

    public function down(): void
    {
        Parameter::where('parameter_code', self::CODE)->delete();
    }
};
