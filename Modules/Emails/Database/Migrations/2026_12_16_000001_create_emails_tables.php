<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del módulo Emails:
 * - emails_settings: configuración SMTP/IMAP y retención.
 * - emails_logs: registro de todos los correos enviados.
 * - emails_protections: reglas para no eliminar correos por email, dominio o proveedor.
 * - emails_templates / emails_template_versions: plantillas editables de todos los módulos.
 * - emails_contacts: lista de destinatarios con dueño y empresa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mailer', 40)->default('smtp');
            $table->string('host', 190)->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('encryption', 20)->nullable();
            $table->string('username', 190)->nullable();
            $table->text('password')->nullable();
            $table->string('from_address', 190)->nullable();
            $table->string('from_name', 190)->nullable();
            $table->unsignedInteger('timeout')->nullable();
            $table->unsignedInteger('retention_days')->default(90);
            $table->boolean('imap_enabled')->default(false);
            $table->string('imap_host', 190)->nullable();
            $table->unsignedInteger('imap_port')->nullable();
            $table->string('imap_encryption', 20)->nullable();
            $table->string('imap_username', 190)->nullable();
            $table->text('imap_password')->nullable();
            $table->string('imap_folder', 100)->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('emails_logs', function (Blueprint $table) {
            $table->id();
            $table->string('message_id', 190)->nullable()->index();
            $table->string('mailer', 60)->nullable();
            $table->string('provider', 190)->nullable();
            $table->string('from_address', 190)->nullable();
            $table->string('from_name', 190)->nullable();
            $table->json('to_emails')->nullable();
            $table->json('cc_emails')->nullable();
            $table->json('bcc_emails')->nullable();
            $table->string('subject', 500)->nullable();
            $table->longText('body_html')->nullable();
            $table->longText('body_text')->nullable();
            $table->json('attachments')->nullable();
            $table->string('status', 30)->default('enviado');
            $table->text('error')->nullable();
            $table->string('mailable', 190)->nullable();
            $table->boolean('is_protected')->default(false);
            $table->string('protection_reason', 255)->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'sent_at']);
        });

        Schema::create('emails_protections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // email | domain | provider
            $table->string('value', 190);
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['type', 'value']);
        });

        Schema::create('emails_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('module', 60)->default('Core');
            $table->string('module_label', 100)->default('Sistema');
            $table->string('name', 150);
            $table->string('group', 100)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('view', 190)->nullable();
            $table->string('subject', 255);
            $table->longText('body')->nullable();
            $table->json('variables')->nullable();
            $table->json('loops')->nullable();
            $table->json('attachments')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('seeded_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('emails_template_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->string('subject', 255);
            $table->longText('body')->nullable();
            $table->string('note', 150)->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->index('template_id');
        });

        Schema::create('emails_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190);
            $table->string('email', 190)->unique();
            $table->string('company', 190)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails_contacts');
        Schema::dropIfExists('emails_template_versions');
        Schema::dropIfExists('emails_templates');
        Schema::dropIfExists('emails_protections');
        Schema::dropIfExists('emails_logs');
        Schema::dropIfExists('emails_settings');
    }
};
