<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El edéntulo total se guarda por maxilar (superior e inferior). El
     * odontograma dibuja una línea azul continua sobre las piezas afectadas.
     */
    public function up(): void
    {
        Schema::table('heal_odontograms', function (Blueprint $table) {
            $table->json('edentulous')->nullable()->after('bridges');
        });
    }

    public function down(): void
    {
        Schema::table('heal_odontograms', function (Blueprint $table) {
            $table->dropColumn('edentulous');
        });
    }
};
