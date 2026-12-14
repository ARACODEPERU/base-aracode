<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los puentes se guardan aparte de las piezas: cada uno une dos pilares y
     * el odontograma dibuja la doble línea azul entre ellos.
     */
    public function up(): void
    {
        Schema::table('heal_odontograms', function (Blueprint $table) {
            $table->json('bridges')->nullable()->after('teeth');
        });
    }

    public function down(): void
    {
        Schema::table('heal_odontograms', function (Blueprint $table) {
            $table->dropColumn('bridges');
        });
    }
};
