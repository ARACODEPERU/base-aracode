<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Curso asíncrono: se dicta con clases grabadas, así que no tiene sesiones en
 * vivo ni fecha de fin. La landing y la ficha de negociación muestran en su
 * lugar «Curso Asíncrono con N clases grabadas»; el número de clases se sigue
 * guardando en sessions_count.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('aca_courses', 'is_async')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->boolean('is_async')->default(false)->after('sessions_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('aca_courses', 'is_async')) {
            Schema::table('aca_courses', function (Blueprint $table) {
                $table->dropColumn('is_async');
            });
        }
    }
};
