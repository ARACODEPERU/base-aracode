<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Tipo de documento legal del CMS al que apunta cada casilla del bloque F.
 *
 * La constancia de aceptación de una negociación guarda la versión vigente del
 * documento legal del CMS, así que cada casilla declara de qué tipo toma esa
 * versión (terms, refunds, privacy, cookies, aviso legal o libro de
 * reclamaciones).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('security_base_text_options', 'legal_type')) {
            Schema::table('security_base_text_options', function (Blueprint $table) {
                $table->string('legal_type', 40)
                    ->nullable()
                    ->after('url')
                    ->comment('tipo del documento legal del CMS (terms, refunds, privacy...)');
            });
        }

        // Se completa solo lo que esté vacío: una elección hecha en la pantalla no
        // se pisa si la migración se vuelve a ejecutar.
        foreach (SecurityBaseTextOption::DEFAULT_LEGAL_TYPES as $key => $type) {
            DB::table('security_base_text_options')
                ->where('key', $key)
                ->whereNull('legal_type')
                ->update(['legal_type' => $type, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('security_base_text_options', 'legal_type')) {
            Schema::table('security_base_text_options', function (Blueprint $table) {
                $table->dropColumn('legal_type');
            });
        }
    }
};
