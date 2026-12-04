<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Constancia de las aceptaciones legales del carrito de compras: se guarda en la
 * venta aprobada con la misma forma que client_data.legal_accepted de la ficha
 * de negociación (aceptación, versión del documento y datos del cliente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('onli_sales', function (Blueprint $table) {
            if (! Schema::hasColumn('onli_sales', 'legal_accepted')) {
                $table->json('legal_accepted')->nullable()->after('response_payer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('onli_sales', function (Blueprint $table) {
            if (Schema::hasColumn('onli_sales', 'legal_accepted')) {
                $table->dropColumn('legal_accepted');
            }
        });
    }
};
