<?php

namespace Modules\Ai\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarifa editable de transcripción de voz, en dólares por minuto de audio.
 */
class AiSpeechPrice extends Model
{
    protected $table = 'ai_speech_prices';

    protected $fillable = [
        'provider',
        'model',
        'price_per_minute',
        'sale_price_per_minute',
        'currency',
        'active',
    ];

    protected $casts = [
        'price_per_minute' => 'float',
        'sale_price_per_minute' => 'float',
        'active' => 'boolean',
    ];
}
