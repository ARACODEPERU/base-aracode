<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuenta SMTP propia para el envío de comprobantes de pago (facturas, boletas
 * y comprobante electrónico). Si no tiene servidor configurado, se usa la
 * cuenta principal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emails_settings', function (Blueprint $table) {
            $table->string('payment_host', 190)->nullable()->after('timeout');
            $table->unsignedInteger('payment_port')->nullable()->after('payment_host');
            $table->string('payment_encryption', 20)->nullable()->after('payment_port');
            $table->string('payment_username', 190)->nullable()->after('payment_encryption');
            $table->text('payment_password')->nullable()->after('payment_username');
            $table->string('payment_from_address', 190)->nullable()->after('payment_password');
            $table->string('payment_from_name', 190)->nullable()->after('payment_from_address');
            $table->unsignedInteger('payment_timeout')->nullable()->after('payment_from_name');
        });
    }

    public function down(): void
    {
        Schema::table('emails_settings', function (Blueprint $table) {
            $table->dropColumn([
                'payment_host',
                'payment_port',
                'payment_encryption',
                'payment_username',
                'payment_password',
                'payment_from_address',
                'payment_from_name',
                'payment_timeout',
            ]);
        });
    }
};
