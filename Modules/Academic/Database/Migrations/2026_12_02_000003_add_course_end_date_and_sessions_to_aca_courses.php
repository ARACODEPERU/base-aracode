<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos de calendario del curso que necesita la ficha de negociación:
 *
 * course_end_date  fecha de fin del curso (la de inicio ya vivía en
 *                  course_day / course_month / course_year).
 * sessions_count   número de sesiones en vivo.
 *
 * Ambos son opcionales: un curso sin estos datos sigue funcionando y en la
 * ficha se muestra "por confirmar" en el bloque de fechas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('aca_courses', 'course_end_date')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->date('course_end_date')->nullable()->after('course_year');
            });
        }

        if (! Schema::hasColumn('aca_courses', 'sessions_count')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->unsignedSmallInteger('sessions_count')->nullable()->after('course_end_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('aca_courses', 'sessions_count')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->dropColumn('sessions_count');
            });
        }

        if (Schema::hasColumn('aca_courses', 'course_end_date')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->dropColumn('course_end_date');
            });
        }
    }
};
