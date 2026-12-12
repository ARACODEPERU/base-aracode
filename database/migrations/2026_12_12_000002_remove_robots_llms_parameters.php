<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Quita robots.txt y llms.txt de Parametros del sistema.
 *
 * Ahora se editan en CMS > LLMs / Robots, que escribe los archivos
 * directamente. Las filas P000026 y P000027 ya no se usan.
 */
return new class extends Migration
{
    private const CODES = ['P000026', 'P000027'];

    public function up(): void
    {
        DB::table('parameters')->whereIn('parameter_code', self::CODES)->delete();
    }

    public function down(): void
    {
        // No se restauran: los archivos se administran desde el CMS.
    }
};
