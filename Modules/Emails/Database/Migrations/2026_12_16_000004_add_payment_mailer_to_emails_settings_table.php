<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mailer de la cuenta de comprobantes de pago (smtp, sendmail o log).
 * Si queda vacío junto con el servidor, se usa la cuenta principal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emails_settings', function (Blueprint $table) {
            $table->string('payment_mailer', 40)->nullable()->after('timeout');
        });
    }

    public function down(): void
    {
        Schema::table('emails_settings', function (Blueprint $table) {
            $table->dropColumn('payment_mailer');
        });
    }
};
