<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda el consentimiento de los formularios de captacion:
 *
 *   privacy_accepted      Acepto la Politica de Privacidad (obligatorio).
 *   privacy_accepted_at   Fecha de la aceptacion.
 *   privacy_version       Version del documento aceptado.
 *   marketing_accepted    Acepto informacion comercial por correo y WhatsApp (opcional).
 *   marketing_accepted_at Fecha de la autorizacion comercial.
 */
return new class extends Migration
{
    private const TABLES = ['cms_subscribers', 'cms_landing_leads'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            $this->addColumns($tableName);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach (array_keys($this->columns()) as $column) {
                if (! Schema::hasColumn($tableName, $column)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }

    private function addColumns(string $tableName): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        foreach ($this->columns() as $column => $definition) {
            if (Schema::hasColumn($tableName, $column)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definition) {
                $definition($table);
            });
        }
    }

    /**
     * @return array<string, callable(Blueprint): void>
     */
    private function columns(): array
    {
        return [
            'privacy_accepted' => fn (Blueprint $table) => $table->boolean('privacy_accepted')->default(false),
            'privacy_accepted_at' => fn (Blueprint $table) => $table->timestamp('privacy_accepted_at')->nullable(),
            'privacy_version' => fn (Blueprint $table) => $table->string('privacy_version', 20)->nullable(),
            'marketing_accepted' => fn (Blueprint $table) => $table->boolean('marketing_accepted')->default(false),
            'marketing_accepted_at' => fn (Blueprint $table) => $table->timestamp('marketing_accepted_at')->nullable(),
        ];
    }
};
