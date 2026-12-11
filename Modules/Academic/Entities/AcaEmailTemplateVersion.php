<?php

namespace Modules\Academic\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Copia del asunto y el HTML anteriores a cada cambio de una plantilla.
 * Permite ver el historial y volver a una versión.
 */
class AcaEmailTemplateVersion extends Model
{
    protected $table = 'aca_email_template_versions';

    protected $fillable = [
        'template_id',
        'subject',
        'body',
        'note',
        'changed_by',
    ];

    public function template()
    {
        return $this->belongsTo(AcaEmailTemplate::class, 'template_id');
    }
}
