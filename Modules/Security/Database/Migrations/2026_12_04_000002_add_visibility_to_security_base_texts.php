<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visibilidad maestra de los textos base por bloque.
 *
 * `visible` manda sobre todo: si está apagado, el bloque no se ve en ninguna
 * pantalla ni en ningún curso, aunque el curso lo tenga marcado.
 *
 * `allow_course_config` decide si el bloque se puede configurar por curso. Si
 * está apagado, el bloque se ve en todos los cursos y el check del curso se
 * ignora («sí o sí»). En el bloque F gobierna sus tres casillas legales.
 *
 * Con los valores por defecto todo queda como hoy: visible y configurable.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_base_texts')) {
            return;
        }

        $addVisible = ! Schema::hasColumn('security_base_texts', 'visible');
        $addAllow = ! Schema::hasColumn('security_base_texts', 'allow_course_config');

        if (! $addVisible && ! $addAllow) {
            return;
        }

        Schema::table('security_base_texts', function (Blueprint $table) use ($addVisible, $addAllow) {
            if ($addVisible) {
                $table->boolean('visible')->default(true);
            }

            if ($addAllow) {
                $table->boolean('allow_course_config')->default(true);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('security_base_texts')) {
            return;
        }

        $dropVisible = Schema::hasColumn('security_base_texts', 'visible');
        $dropAllow = Schema::hasColumn('security_base_texts', 'allow_course_config');

        if (! $dropVisible && ! $dropAllow) {
            return;
        }

        Schema::table('security_base_texts', function (Blueprint $table) use ($dropVisible, $dropAllow) {
            if ($dropVisible) {
                $table->dropColumn('visible');
            }

            if ($dropAllow) {
                $table->dropColumn('allow_course_config');
            }
        });
    }
};
