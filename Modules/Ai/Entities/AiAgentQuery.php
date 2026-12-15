<?php

namespace Modules\Ai\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una consulta a un agente especializado: pregunta, respuesta, tokens y costo.
 */
class AiAgentQuery extends Model
{
    protected $table = 'ai_agent_queries';

    protected $fillable = [
        'user_id',
        'ai_agent_id',
        'agent_name',
        'question',
        'answer',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'cost_usd',
        'sale_cost_usd',
        'status',
        'error',
    ];

    protected $casts = [
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
        'cost_usd' => 'float',
        'sale_cost_usd' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agent_id');
    }
}
