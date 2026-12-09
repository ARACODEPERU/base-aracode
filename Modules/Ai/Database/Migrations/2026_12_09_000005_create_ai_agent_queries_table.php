<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de consultas a los agentes especializados.
 *
 * Guarda la pregunta, la respuesta, los tokens y el costo de cada consulta,
 * aunque el alumno haya cerrado la ventana. Se muestra en IA → Consumo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_agent_queries')) {
            return;
        }

        Schema::create('ai_agent_queries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('ai_agent_id')->nullable();
            $table->string('agent_name');
            $table->text('question');
            $table->longText('answer')->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('cost_usd', 12, 6)->default(0);
            $table->string('status', 20)->default('ok');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['ai_agent_id', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_queries');
    }
};
