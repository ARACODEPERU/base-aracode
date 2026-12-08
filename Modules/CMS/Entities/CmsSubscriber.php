<?php

namespace Modules\CMS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CmsSubscriber extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name', 'email', 'phone', 'client_ip', 'read', 'subject', 'interests', 'message',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
        'fbclid', 'gclid', 'referer', 'landing_url', 'traffic_source',
        'privacy_accepted', 'privacy_accepted_at', 'privacy_version',
        'marketing_accepted', 'marketing_accepted_at'
    ];

    /**
     * Los temas de interés se guardan como lista de claves del catálogo
     * Modules\CMS\Support\FreeCourseTopics.
     */
    protected $casts = [
        'interests' => 'array',
        'privacy_accepted' => 'boolean',
        'privacy_accepted_at' => 'datetime',
        'marketing_accepted' => 'boolean',
        'marketing_accepted_at' => 'datetime',
    ];

    protected static function newFactory()
    {
        return \Modules\CMS\Database\factories\CmsSubscriberFactory::new();
    }
}
