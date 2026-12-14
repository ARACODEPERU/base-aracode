<?php

namespace Modules\Health\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un diagnóstico CIE10 de la atención: código, descripción y comentario.
 */
class HealAttentionDiagnosis extends Model
{
    protected $table = 'heal_attention_diagnoses';

    protected $fillable = [
        'attention_id',
        'cie10_id',
        'code',
        'description',
        'comment',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function attention(): BelongsTo
    {
        return $this->belongsTo(HealAttention::class, 'attention_id');
    }

    public function cie10(): BelongsTo
    {
        return $this->belongsTo(HealCie10::class, 'cie10_id');
    }
}
