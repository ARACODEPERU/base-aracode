<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Corrige la plantilla de comprobante electrónico que mostraba «S/.» fijo.
     *
     * Ahora el monto de cada línea y el total llegan con el símbolo de la
     * moneda del comprobante (S/ o US$), así que la plantilla no debe
     * anteponer soles a mano.
     */
    public function up(): void
    {
        if (! Schema::hasTable('emails_templates')) {
            return;
        }

        $row = DB::table('emails_templates')->where('key', 'comprobante_electronico')->first();

        if (! $row) {
            return;
        }

        $body = str_replace(
            ['S/. {{monto}}', 'S/. {{comprobante.total}}'],
            ['{{monto}}', '{{comprobante.total}}'],
            (string) $row->body,
        );

        if ($body !== (string) $row->body) {
            DB::table('emails_templates')->where('id', $row->id)->update([
                'body' => $body,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // No se revierte: la plantilla anterior mostraba soles fijos en comprobantes en dólares.
    }
};
