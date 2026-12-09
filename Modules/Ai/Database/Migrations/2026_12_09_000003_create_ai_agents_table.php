<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agentes especializados del chat del alumno.
 *
 * Cada agente es una persona (sin cuenta de usuario) que aparece como contacto
 * en el chat. El ID de agente y la API Key se leen de los parámetros del
 * sistema (IA-00015 a IA-00020), así que aquí solo se guarda la relación.
 */
return new class extends Migration
{
    private const AGENTS = [
        [
            'slug' => 'contable',
            'name' => 'Agente contable',
            'number' => 'AGENTE-CONTABLE',
            'agent_id_parameter' => 'IA-00015',
            'api_key_parameter' => 'IA-00018',
        ],
        [
            'slug' => 'tributario',
            'name' => 'Agente tributario',
            'number' => 'AGENTE-TRIBUTARIO',
            'agent_id_parameter' => 'IA-00016',
            'api_key_parameter' => 'IA-00019',
        ],
        [
            'slug' => 'laboral',
            'name' => 'Agente laboral',
            'number' => 'AGENTE-LABORAL',
            'agent_id_parameter' => 'IA-00017',
            'api_key_parameter' => 'IA-00020',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('people')) {
            return;
        }

        if (! Schema::hasTable('ai_agents')) {
            Schema::create('ai_agents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('person_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('agent_id_parameter', 20);
                $table->string('api_key_parameter', 20);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        foreach (self::AGENTS as $agent) {
            $personId = DB::table('people')->where('number', $agent['number'])->value('id');

            if (! $personId) {
                $personId = DB::table('people')->insertGetId([
                    'document_type_id' => '0',
                    'short_name' => $agent['name'],
                    'full_name' => $agent['name'],
                    'number' => $agent['number'],
                    'is_client' => false,
                    'is_provider' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('ai_agents')->updateOrInsert(
                ['slug' => $agent['slug']],
                [
                    'person_id' => $personId,
                    'name' => $agent['name'],
                    'agent_id_parameter' => $agent['agent_id_parameter'],
                    'api_key_parameter' => $agent['api_key_parameter'],
                    'active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_agents')) {
            Schema::dropIfExists('ai_agents');
        }
    }
};
