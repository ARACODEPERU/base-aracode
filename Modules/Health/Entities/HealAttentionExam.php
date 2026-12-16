<?php

namespace Modules\Health\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealAttentionExam extends Model
{
    use HasFactory;

    protected $fillable = [
        'attention_id',
        'exam_type',
        'name',
        'description',
        'result',
        'file_path',
        'file_name',
        'ai_instructions',
        'ai_result',
        'ai_provider',
        'ai_model',
        'ai_analyzed_at',
    ];

    protected $casts = [
        'ai_analyzed_at' => 'datetime',
    ];

    protected $appends = ['file_url'];

    /**
     * URL pública del archivo del estudio, si existe.
     */
    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? asset('storage/' . $this->file_path) : null;
    }

    public function attention(): BelongsTo
    {
        return $this->belongsTo(HealAttention::class, 'attention_id');
    }
}
