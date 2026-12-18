<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One step reached in the contact form by one page load (flow_id).
 */
class ContactFunnelEvent extends Model
{
    public const EVENTS = ['viewed', 'step_2', 'step_3', 'submit_clicked', 'saved', 'failed'];

    public const UPDATED_AT = null;

    protected $fillable = ['flow_id', 'event', 'detail'];

    /**
     * Distinct page loads that reached each event since $since.
     *
     * @return array<string, int>
     */
    public static function summary(\DateTimeInterface $since): array
    {
        $counts = static::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('event, COUNT(DISTINCT flow_id) as flows')
            ->groupBy('event')
            ->pluck('flows', 'event');

        return collect(self::EVENTS)
            ->mapWithKeys(fn (string $event) => [$event => (int) ($counts[$event] ?? 0)])
            ->all();
    }

    public static function record(?string $flowId, string $event, ?string $detail = null): void
    {
        if (!is_string($flowId) || !preg_match('/^[A-Za-z0-9-]{8,64}$/', $flowId) || !in_array($event, self::EVENTS, true)) {
            return;
        }

        try {
            static::create(['flow_id' => $flowId, 'event' => $event, 'detail' => $detail ? mb_substr($detail, 0, 50) : null]);
        } catch (\Throwable $e) {
            // Funnel analytics must never break the contact form.
        }
    }
}
