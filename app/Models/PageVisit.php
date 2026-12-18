<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PageVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_name',
        'page_title',
        'page_url',
        'device_type',
        'ip_address',
        'user_agent',
        'browser',
        'browser_version',
        'platform',
        'platform_version',
        'referrer',
        'session_id',
        'country',
        'city',
        'timezone',
        'latitude',
        'longitude',
        'is_unique_visitor',
        'screen_width',
        'screen_height',
        'time_on_page',
        'is_bot',
        'visitor_id',
        'visit_session_id',
    ];

    /** When pages started reporting their time on page (js/page-time.js went live, UTC). */
    public const PAGE_TIME_SINCE = '2026-12-15 05:14:00';

    /** Visits recorded for something that is not a page a person stays on. */
    public const NOT_A_PAGE = [
        'African_Expansion_Guide_Download' => 'PDF download',
        'BRN_Form_Submission' => 'form submission',
    ];

    /**
     * Plain explanation of the visit's time on page, including why there is none.
     */
    public function timeOnPageLabel(): string
    {
        if ($this->time_on_page !== null) {
            $seconds = (int) $this->time_on_page;

            return $seconds < 1
                ? 'Under 1 second'
                : $seconds . ' ' . ($seconds === 1 ? 'second' : 'seconds') . ' (time the tab was visible)';
        }

        if (isset(self::NOT_A_PAGE[$this->route_name])) {
            return 'Not applicable (' . self::NOT_A_PAGE[$this->route_name] . ')';
        }

        if ($this->created_at && $this->created_at->lt(self::PAGE_TIME_SINCE)) {
            return 'Not recorded (before time tracking started on 15 Dec 2026)';
        }

        return 'No time: no browser activity (likely automated)';
    }

    /**
     * Visits whose page reported back from a real browser (any time on page, even under a second).
     */
    public function scopeBrowserConfirmed($query)
    {
        return $query->whereNotNull('time_on_page');
    }

    /**
     * Signature that lets a page update only its own visit's time on page.
     */
    public static function timeSignature(int|string $visitId): string
    {
        return hash_hmac('sha256', 'page-visit-time|' . $visitId, (string) config('app.key'));
    }

    public static function validTimeSignature(mixed $visitId, mixed $signature): bool
    {
        return is_numeric($visitId) && is_string($signature) && $signature !== ''
            && hash_equals(self::timeSignature((int) $visitId), $signature);
    }

    protected $casts = [
        'is_bot' => 'boolean',
        'is_unique_visitor' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // Scopes for filtering

    /**
     * Exclude bots, scripts and monitors (flagged by analytics:flag-bots).
     */
    public function scopeHumans($query)
    {
        return $query->where(function ($q) {
            $q->where('is_bot', false)->orWhereNull('is_bot');
        });
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year);
    }

    public function scopeLastDays($query, $days)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeByDevice($query, $deviceType)
    {
        return $query->where('device_type', $deviceType);
    }

    public function scopeByCountry($query, $country)
    {
        return $query->where('country', $country);
    }

    public function scopeUniqueVisitors($query)
    {
        return $query->where('is_unique_visitor', true);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}
