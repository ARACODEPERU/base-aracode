<?php

use App\Models\Parameter;
use App\Support\SupportWhatsapp;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea el parámetro del sistema para el enlace de WhatsApp del botón
     * "Necesito Ayuda/Soporte" de la vista del alumno.
     *
     * El código sigue la numeración del grupo PE: usa el siguiente número libre
     * y, si todavía no existe ningún parámetro PE, empieza con PE-00001.
     * El valor queda vacío: el botón no se muestra hasta que el admin ponga
     * el enlace de WhatsApp.
     */
    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        $existentes = Parameter::query()
            ->where('parameter_code', 'like', SupportWhatsapp::PREFIX . '%')
            ->get();

        if ($existentes->contains('description', SupportWhatsapp::DESCRIPTION)) {
            return;
        }

        $mayor = 0;

        foreach ($existentes as $parametro) {
            if (preg_match('/^PE-?(\d+)$/i', trim((string) $parametro->parameter_code), $coincidencias)) {
                $mayor = max($mayor, (int) $coincidencias[1]);
            }
        }

        $codigo = SupportWhatsapp::PREFIX . str_pad((string) ($mayor + 1), 5, '0', STR_PAD_LEFT);

        if (Parameter::where('parameter_code', $codigo)->exists()) {
            return;
        }

        Parameter::create([
            'parameter_code'  => $codigo,
            'description'     => SupportWhatsapp::DESCRIPTION,
            'control_type'    => 'in',
            'json_query_data' => null,
            'value_default'   => null,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        Parameter::where('parameter_code', 'like', SupportWhatsapp::PREFIX . '%')
            ->where('description', SupportWhatsapp::DESCRIPTION)
            ->delete();
    }
};
