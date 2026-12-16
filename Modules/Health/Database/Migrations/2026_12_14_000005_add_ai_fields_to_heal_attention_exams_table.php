<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archivo del estudio y lectura de la IA en los exámenes complementarios.
 *
 * `file_path` ya existía sin uso. Se agregan el nombre original del archivo,
 * las indicaciones del doctor y el resultado del análisis con IA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('heal_attention_exams', function (Blueprint $table) {
            $table->string('file_name', 255)->nullable()->after('file_path');
            $table->text('ai_instructions')->nullable()->after('file_name');
            $table->text('ai_result')->nullable()->after('ai_instructions');
            $table->string('ai_provider', 20)->nullable()->after('ai_result');
            $table->string('ai_model', 100)->nullable()->after('ai_provider');
            $table->timestamp('ai_analyzed_at')->nullable()->after('ai_model');
        });
    }

    public function down(): void
    {
        Schema::table('heal_attention_exams', function (Blueprint $table) {
            $table->dropColumn([
                'file_name',
                'ai_instructions',
                'ai_result',
                'ai_provider',
                'ai_model',
                'ai_analyzed_at',
            ]);
        });
    }
};
