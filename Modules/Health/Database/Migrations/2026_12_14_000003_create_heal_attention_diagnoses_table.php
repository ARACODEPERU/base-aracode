<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Diagnósticos CIE10 de una atención.
 *
 * Una atención puede tener más de un diagnóstico. El código y la descripción
 * se guardan copiados del catálogo para que el historial no cambie si luego
 * se edita el catálogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('heal_attention_diagnoses')) {
            return;
        }

        Schema::create('heal_attention_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attention_id')->constrained('heal_attentions')->cascadeOnDelete();
            $table->foreignId('cie10_id')->nullable()->constrained('heal_cie10s')->nullOnDelete();
            $table->string('code', 20)->nullable();
            $table->string('description', 500)->nullable();
            $table->text('comment')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['attention_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('heal_attention_diagnoses');
    }
};
