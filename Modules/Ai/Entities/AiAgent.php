<?php

namespace Modules\Ai\Entities;

use App\Models\Person;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ai\Support\IaSettings;

/**
 * Agente especializado del chat: una persona que responde con un agente de la
 * Agents API de OpenAI. El ID y la API Key se leen de la tabla `parameters`.
 */
class AiAgent extends Model
{
    protected $table = 'ai_agents';

    /**
     * Avatar por defecto de cada agente especializado, relativo a public/.
     */
    public const DEFAULT_AVATARS = [
        'contable' => '/img/agents/agente-contable.jpg',
        'tributario' => '/img/agents/agente-tributario.jpg',
        'laboral' => '/img/agents/agente-laboral.jpg',
    ];

    protected $fillable = [
        'person_id',
        'name',
        'slug',
        'agent_id_parameter',
        'api_key_parameter',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    /**
     * Imagen visible del agente: conserva la foto personalizada de su persona
     * y usa el robot de la especialidad cuando no tiene foto.
     */
    public function avatarPath(): ?string
    {
        $image = trim((string) ($this->person?->image ?? ''));

        if ($image !== '') {
            return $image;
        }

        return self::DEFAULT_AVATARS[strtolower(trim((string) $this->slug))] ?? null;
    }

    /**
     * ID del agente de OpenAI guardado en el parámetro del sistema.
     */
    public function agentId(): ?string
    {
        $value = trim((string) IaSettings::get((string) $this->agent_id_parameter, ''));

        return $value !== '' ? $value : null;
    }

    /**
     * API Key propia del agente. Null cuando no se configuró: en ese caso el
     * servicio usa la clave general de OpenAI (IA-00001).
     */
    public function apiKey(): ?string
    {
        $value = preg_replace('/[\s\x{200B}-\x{200D}\x{FEFF}\x{00A0}]+/u', '', (string) IaSettings::get((string) $this->api_key_parameter, '')) ?? '';

        return trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Agentes activos con su persona, en el orden de creación.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function activeWithPerson()
    {
        return static::query()
            ->where('active', true)
            ->with('person')
            ->orderBy('id')
            ->get();
    }
}
