<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paleta de marca del panel (Configuraciones → Branding).
     *
     * Guarda los colores por rol en dos modos: { claro: {...}, oscuro: {...} }.
     * Una clave ausente o nula usa el color de fábrica declarado en
     * resources/css/app.css.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->json('brand_palette')->nullable()->after('brand_secondary');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('brand_palette');
        });
    }
};
