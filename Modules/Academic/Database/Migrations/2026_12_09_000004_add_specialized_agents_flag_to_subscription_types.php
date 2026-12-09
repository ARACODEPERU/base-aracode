<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Casilla de suscripción: "Agentes especializados".
 *
 * Solo los alumnos con una suscripción activa que tenga esta casilla ven los
 * contactos Agente contable, Agente tributario y Agente laboral en el chat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aca_subscription_types')
            || Schema::hasColumn('aca_subscription_types', 'can_use_specialized_agents')) {
            return;
        }

        Schema::table('aca_subscription_types', function (Blueprint $table) {
            $table->boolean('can_use_specialized_agents')->default(false)->after('can_view_specialization_webinars');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('aca_subscription_types')
            && Schema::hasColumn('aca_subscription_types', 'can_use_specialized_agents')) {
            Schema::table('aca_subscription_types', function (Blueprint $table) {
                $table->dropColumn('can_use_specialized_agents');
            });
        }
    }
};
