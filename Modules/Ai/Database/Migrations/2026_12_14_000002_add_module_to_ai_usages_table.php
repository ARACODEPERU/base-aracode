<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Ai\Support\AiModules;

/**
 * Módulo y agente de cada consumo de IA.
 *
 * El consumo ya se registraba con proveedor, modelo y pantalla, pero no se
 * podía decir de qué módulo salió ni filtrar por él. Los registros anteriores
 * se rellenan deduciendo el módulo del prefijo de la pantalla.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_usages')) {
            return;
        }

        Schema::table('ai_usages', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_usages', 'module')) {
                $table->string('module', 40)->nullable()->after('screen');
            }

            if (! Schema::hasColumn('ai_usages', 'agent')) {
                $table->string('agent', 120)->nullable()->after('module');
            }
        });

        Schema::table('ai_usages', function (Blueprint $table) {
            $table->index('module');
            $table->index('agent');
        });

        // Relleno de los registros que ya existían.
        $pantallas = DB::table('ai_usages')
            ->whereNull('module')
            ->distinct()
            ->pluck('screen');

        foreach ($pantallas as $pantalla) {
            $modulo = AiModules::desdePantalla($pantalla);

            if ($modulo === null) {
                continue;
            }

            DB::table('ai_usages')
                ->where('screen', $pantalla)
                ->update(['module' => $modulo]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_usages')) {
            return;
        }

        Schema::table('ai_usages', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->dropIndex(['agent']);
            $table->dropColumn(['module', 'agent']);
        });
    }
};
