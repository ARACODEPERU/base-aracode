<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versión del documento legal del Libro de Reclamaciones que estaba vigente
 * cuando el consumidor registró su reclamo.
 *
 * Se guardan el id, la versión y el título del documento del CMS para poder
 * demostrar después qué texto aceptó el consumidor, aunque más adelante se
 * publique otra versión. Es idempotente: solo agrega las columnas que faltan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('complaints_books')) {
            return;
        }

        Schema::table('complaints_books', function (Blueprint $table) {
            if (! Schema::hasColumn('complaints_books', 'legal_document_id')) {
                $table->unsignedBigInteger('legal_document_id')->nullable()->after('status')
                    ->comment('documento legal del CMS vigente al registrar el reclamo');
            }

            if (! Schema::hasColumn('complaints_books', 'legal_document_version')) {
                $table->unsignedInteger('legal_document_version')->nullable()->after('legal_document_id')
                    ->comment('version del documento legal aceptada');
            }

            if (! Schema::hasColumn('complaints_books', 'legal_document_title')) {
                $table->string('legal_document_title', 255)->nullable()->after('legal_document_version')
                    ->comment('titulo del documento legal aceptado');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('complaints_books')) {
            return;
        }

        Schema::table('complaints_books', function (Blueprint $table) {
            foreach (['legal_document_title', 'legal_document_version', 'legal_document_id'] as $columna) {
                if (Schema::hasColumn('complaints_books', $columna)) {
                    $table->dropColumn($columna);
                }
            }
        });
    }
};
