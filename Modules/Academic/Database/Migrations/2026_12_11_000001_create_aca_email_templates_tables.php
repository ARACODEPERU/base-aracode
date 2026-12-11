<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plantillas de los correos del módulo Académico.
 *
 * Cada fila es un correo editable (clave fija) con su asunto y su HTML. Cuando
 * la fila falta, está vacía, está inactiva o el render falla, el correo usa el
 * Blade de siempre: la plataforma nunca queda sin enviar un aviso.
 *
 * `aca_email_template_versions` guarda el estado anterior a cada cambio para
 * poder ver el historial y restaurar una versión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aca_email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->string('view', 150);
            $table->string('subject', 255);
            $table->longText('body')->nullable();
            $table->json('variables')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('seeded_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('aca_email_template_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->string('subject', 255);
            $table->longText('body')->nullable();
            $table->string('note', 150)->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->index('template_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aca_email_template_versions');
        Schema::dropIfExists('aca_email_templates');
    }
};
