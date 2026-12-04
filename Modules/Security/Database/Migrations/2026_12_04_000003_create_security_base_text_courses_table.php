<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visibilidad por curso de los bloques de Textos base.
 *
 * Cada fila guarda si un bloque (A a F) o una casilla del bloque F se muestra
 * con un curso. Solo se consultan cuando el bloque tiene marcado «Permitir
 * configurar en el curso» en Configuraciones → Textos base; si no, el bloque se
 * ve en todos los cursos.
 *
 * No lleva clave foránea a aca_courses: Security no depende de Academic y la
 * fila se ignora si el curso ya no existe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('security_base_text_courses')) {
            return;
        }

        Schema::create('security_base_text_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id')->index('security_base_text_courses_course_index');
            // Código del bloque (A..F) o clave de la casilla (terminos, ...).
            $table->string('key', 30);
            $table->boolean('visible')->default(true);
            $table->timestamps();

            $table->unique(['course_id', 'key'], 'security_base_text_courses_course_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_base_text_courses');
    }
};
