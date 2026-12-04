<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versiones de los documentos legales del sitio web: Términos y Condiciones,
 * Política de Devoluciones, Reembolsos y Transferencias, Política de
 * Privacidad, Política de Cookies, Aviso Legal y Libro de Reclamaciones.
 *
 * Cada fila es una versión independiente de un tipo de documento. La versión
 * es consecutiva por tipo (`unique(type, version)`) y `is_active` marca la
 * única versión vigente y visible en la web para ese tipo. La regla de "solo
 * una activa por tipo" se aplica en el controlador dentro de una transacción;
 * no se usa un índice parcial para que la migración funcione igual en MySQL y
 * en SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Idempotente: en bases donde la tabla ya exista no se vuelve a crear.
        if (Schema::hasTable('cms_legal_documents')) {
            return;
        }

        Schema::create('cms_legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->comment('terms | refunds | privacy | cookies | legal_notice | complaints_book');
            $table->unsignedInteger('version')->comment('consecutivo por tipo de documento');
            $table->string('title', 255)->comment('titulo visible de la version');
            $table->longText('content')->comment('contenido HTML del documento');
            $table->date('effective_from')->comment('fecha desde la que es vigente');
            $table->boolean('is_active')->default(false)->comment('solo una version activa por tipo');
            $table->timestamp('published_at')->nullable()->comment('ultima vez que se publico');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_legal_documents');
    }
};
