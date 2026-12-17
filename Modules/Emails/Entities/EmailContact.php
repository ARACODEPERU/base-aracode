<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Contacto de correo con el nombre del dueño y la empresa que representa.
 */
class EmailContact extends Model
{
    protected $table = 'emails_contacts';

    protected $fillable = [
        'name',
        'email',
        'company',
        'phone',
        'note',
        'created_by',
    ];
}
