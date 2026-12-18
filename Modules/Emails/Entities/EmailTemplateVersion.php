<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;

class EmailTemplateVersion extends Model
{
    protected $table = 'emails_template_versions';

    protected $fillable = [
        'template_id',
        'subject',
        'body',
        'note',
        'changed_by',
    ];
}
