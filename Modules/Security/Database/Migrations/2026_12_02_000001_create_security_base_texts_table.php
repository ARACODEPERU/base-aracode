<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Security\Entities\SecurityBaseText;

/**
 * Textos base reutilizados en las pantallas comerciales.
 *
 * Cada fila es un bloque (A a F) con el texto que el negocio puede editar desde
 * Configuraciones → Textos base: titular, vigencia del acceso, fechas, casillas
 * legales y los dos bloques ACCA. Los textos de fábrica viven en la entidad
 * (SecurityBaseText::defaultRows) para no duplicarlos aquí.
 *
 * Los bloques C y E se crean sin texto: no se muestran en la negociación hasta
 * que se carguen desde la pantalla.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_base_texts')) {
            Schema::create('security_base_texts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 1)->unique('security_base_texts_code_unique');
                $table->string('name', 120)->nullable();
                $table->string('place', 255)->nullable();
                $table->longText('body')->nullable();
                $table->timestamps();
            });
        }

        $now = now();

        // updateOrInsert deja la migración re-ejecutable sin duplicar filas ni
        // pisar un texto que ya se haya editado desde la pantalla.
        foreach (SecurityBaseText::defaultRows() as $row) {
            if (DB::table('security_base_texts')->where('code', $row['code'])->exists()) {
                continue;
            }

            DB::table('security_base_texts')->insert(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('security_base_texts');
    }
};
