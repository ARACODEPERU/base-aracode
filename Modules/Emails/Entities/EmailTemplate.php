<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Plantilla editable de correo (todos los módulos en un solo lugar).
 */
class EmailTemplate extends Model
{
    protected $table = 'emails_templates';

    protected $fillable = [
        'key',
        'module',
        'module_label',
        'name',
        'group',
        'description',
        'view',
        'subject',
        'body',
        'variables',
        'loops',
        'attachments',
        'active',
        'seeded_at',
        'updated_by',
    ];

    protected $casts = [
        'variables' => 'array',
        'loops' => 'array',
        'attachments' => 'array',
        'active' => 'boolean',
        'seeded_at' => 'datetime',
    ];

    public function versions()
    {
        return $this->hasMany(EmailTemplateVersion::class, 'template_id')->latest('id');
    }

    public static function tableExists(): bool
    {
        return Schema::hasTable('emails_templates');
    }
}
