<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A tracked call-to-action click or form send (js/page-time.js → POST /te). */
class TrackedEvent extends Model
{
    protected $fillable = [
        'event_key', 'label', 'target_url', 'route_name', 'page_visit_id', 'visitor_id', 'visit_session_id', 'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
