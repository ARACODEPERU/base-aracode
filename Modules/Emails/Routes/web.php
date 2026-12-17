<?php

use Illuminate\Support\Facades\Route;
use Modules\Emails\Http\Controllers\EmailsController;

Route::middleware(['auth', 'verified', 'invalid_updated_information', 'user_activity_log', 'permission:emails_module'])
    ->prefix('emails')
    ->group(function () {
        Route::get('/', [EmailsController::class, 'index'])->name('emails_index');

        // Enviados y protecciones
        Route::get('logs', [EmailsController::class, 'logs'])->name('emails_logs');
        Route::get('logs/{id}', [EmailsController::class, 'showLog'])->name('emails_logs_show');
        Route::post('logs/{id}/protect', [EmailsController::class, 'toggleProtect'])->name('emails_logs_protect');
        Route::delete('logs/{id}', [EmailsController::class, 'destroyLog'])->name('emails_logs_destroy');
        Route::post('protections', [EmailsController::class, 'storeProtection'])->name('emails_protections_store');
        Route::delete('protections/{id}', [EmailsController::class, 'destroyProtection'])->name('emails_protections_destroy');

        // Configuración SMTP / retención / IMAP
        Route::post('config', [EmailsController::class, 'updateConfig'])->name('emails_config_update');

        // Redactar
        Route::post('compose', [EmailsController::class, 'compose'])->name('emails_compose');

        // Plantillas
        Route::post('templates/update', [EmailsController::class, 'updateTemplate'])->name('emails_templates_update');
        Route::post('templates/preview', [EmailsController::class, 'previewTemplate'])->name('emails_templates_preview');
        Route::post('templates/test', [EmailsController::class, 'testTemplate'])->name('emails_templates_test');
        Route::post('templates/restore', [EmailsController::class, 'restoreTemplate'])->name('emails_templates_restore');
        Route::get('templates/versions', [EmailsController::class, 'versionsTemplate'])->name('emails_templates_versions');
        Route::post('templates/versions/restore', [EmailsController::class, 'restoreTemplateVersion'])->name('emails_templates_version_restore');
        Route::post('templates/images', [EmailsController::class, 'uploadTemplateImage'])->name('emails_templates_image_upload');

        // Contactos
        Route::get('contacts', [EmailsController::class, 'contactsList'])->name('emails_contacts_list');
        Route::post('contacts', [EmailsController::class, 'storeContact'])->name('emails_contacts_store');
        Route::post('contacts/{id}', [EmailsController::class, 'updateContact'])->name('emails_contacts_update');
        Route::delete('contacts/{id}', [EmailsController::class, 'destroyContact'])->name('emails_contacts_destroy');

        // Facturas / Boletas
        Route::post('invoices/send', [EmailsController::class, 'sendInvoice'])->name('emails_invoices_send');

        // Recibidos (IMAP)
        Route::get('imap/messages', [EmailsController::class, 'imapMessages'])->name('emails_imap_messages');
        Route::get('imap/messages/{uid}', [EmailsController::class, 'imapMessage'])->name('emails_imap_message');
        Route::post('imap/test', [EmailsController::class, 'imapTest'])->name('emails_imap_test');
    });
