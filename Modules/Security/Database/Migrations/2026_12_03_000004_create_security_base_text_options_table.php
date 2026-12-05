<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Casillas legales del bloque F de Textos base.
 *
 * Cada fila guarda el texto de un check, el enlace del documento y si se
 * muestra en el formulario público de la negociación. Se siembran las tres
 * casillas con los textos y enlaces que ya usaba el formulario, así que el
 * cliente sigue viendo exactamente los mismos checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_base_text_options')) {
            Schema::create('security_base_text_options', function (Blueprint $table) {
                $table->id();
                $table->string('key', 30)->unique('security_base_text_options_key_unique');
                $table->string('label', 255)->nullable();
                $table->string('url', 500)->nullable();
                $table->boolean('visible')->default(true);
                $table->timestamps();
            });
        }

        $now = now();

        // Solo se insertan las columnas que ya existen: `legal_type` se agrega
        // en la migración 2026_12_03_000005, que se encarga de rellenarla.
        $columns = Schema::getColumnListing('security_base_text_options');

        // Se inserta solo lo que falte: la migración se puede re-ejecutar sin
        // duplicar filas ni pisar un texto ya editado desde la pantalla.
        foreach (SecurityBaseTextOption::defaultRows() as $row) {
            if (DB::table('security_base_text_options')->where('key', $row['key'])->exists()) {
                continue;
            }

            $row = array_intersect_key($row, array_flip($columns));

            DB::table('security_base_text_options')->insert(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('security_base_text_options');
    }
};
