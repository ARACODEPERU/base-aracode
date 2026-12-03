<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estructura visual de los documentos legales.
 *
 * `sections` guarda la página como una lista ordenada de bloques (cabecera,
 * información clave, cláusulas numeradas, avisos, tarjetas, contacto, CTA),
 * de modo que cada documento pueda tener un diseño propio sin tocar código.
 * `design` guarda los ajustes globales de la página: color de acento, si se
 * muestra el índice de contenidos y la imagen de cabecera.
 *
 * La columna `content` se conserva: el controlador la llena con el HTML de
 * las secciones para búsquedas, vistas antiguas y enlaces de aceptación.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_legal_documents')) {
            return;
        }

        Schema::table('cms_legal_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_legal_documents', 'sections')) {
                $table->json('sections')->nullable()->after('content')
                    ->comment('bloques ordenados de la pagina: hero, highlights, legal_sections, notice, rich_text, cards, contact, cta');
            }

            if (! Schema::hasColumn('cms_legal_documents', 'design')) {
                $table->json('design')->nullable()->after('sections')
                    ->comment('apariencia de la pagina: accent, show_index, hero_image');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('cms_legal_documents')) {
            return;
        }

        Schema::table('cms_legal_documents', function (Blueprint $table) {
            if (Schema::hasColumn('cms_legal_documents', 'design')) {
                $table->dropColumn('design');
            }

            if (Schema::hasColumn('cms_legal_documents', 'sections')) {
                $table->dropColumn('sections');
            }
        });
    }
};
