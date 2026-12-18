<?php

namespace App\Models\Concerns;

use App\Support\VisitorIds;

/**
 * Stamps a new record with the visitor/session ids of the browser that sent it
 * (see VisitorIds). Records created without a visitor's browser — the Marketing
 * Engine bridge, admin screens, console — have no such cookies and stay empty.
 */
trait RecordsVisitorIds
{
    public static function bootRecordsVisitorIds(): void
    {
        static::creating(function ($model) {
            $ids = VisitorIds::current(app()->bound('request') ? request() : null);

            if ($ids['visitor'] && empty($model->getAttribute('visitor_id'))) {
                $model->setAttribute('visitor_id', $ids['visitor']);
            }
            if ($ids['session'] && empty($model->getAttribute('visit_session_id'))) {
                $model->setAttribute('visit_session_id', $ids['session']);
            }
        });
    }
}
