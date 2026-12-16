<?php

namespace Modules\Integrationhub\Entities;

use Illuminate\Database\Eloquent\Model;

class IntegrationBirthdaySend extends Model
{
    protected $table = 'integration_birthday_sends';

    protected $fillable = [
        'person_id',
        'sent_on',
        'status',
        'error_message',
    ];

    protected $casts = [
        'sent_on' => 'date',
    ];
}
