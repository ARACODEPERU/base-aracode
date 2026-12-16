<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_birthday_sends', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('person_id');
            $table->date('sent_on')->comment('Día en que se envió el saludo');
            $table->string('status', 20)->default('queued')->comment('queued, sent o failed');
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            // Una sola fila por persona y día: evita reenviar el saludo.
            $table->unique(['person_id', 'sent_on']);
            $table->index('sent_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_birthday_sends');
    }
};
