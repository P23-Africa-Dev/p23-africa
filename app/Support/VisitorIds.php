<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * First-party analytics ids: random values, no personal data.
 *
 *  - p23_vid: the browser (kept for a year)
 *  - p23_sid: the visit session (ends after 30 minutes without a page view)
 *
 * Page views issue or refresh them; forms only read them, so a lead can be
 * linked to the visit that brought it.
 */
final class VisitorIds
{
    public const VISITOR = 'p23_vid';

    public const SESSION = 'p23_sid';

    public const SESSION_MINUTES = 30;

    private const ATTRIBUTE = 'p23_visitor_ids';

    /** Ids for a page view: reuse valid cookies, create missing ones, and extend both. */
    public static function forPageView(Request $request): array
    {
        if ($issued = $request->attributes->get(self::ATTRIBUTE)) {
            return $issued;
        }

        $ids = [
            'visitor' => self::read($request, self::VISITOR) ?? self::fresh(),
            'session' => self::read($request, self::SESSION) ?? self::fresh(),
        ];

        $secure = $request->isSecure() || (bool) config('session.secure');
        Cookie::queue(Cookie::make(self::VISITOR, $ids['visitor'], 60 * 24 * 365, '/', null, $secure, true, false, 'lax'));
        Cookie::queue(Cookie::make(self::SESSION, $ids['session'], self::SESSION_MINUTES, '/', null, $secure, true, false, 'lax'));

        $request->attributes->set(self::ATTRIBUTE, $ids);

        return $ids;
    }

    /** Ids the browser already has (or that this request issued). Never creates any. */
    public static function current(?Request $request): array
    {
        if (! $request) {
            return ['visitor' => null, 'session' => null];
        }

        return $request->attributes->get(self::ATTRIBUTE) ?? [
            'visitor' => self::read($request, self::VISITOR),
            'session' => self::read($request, self::SESSION),
        ];
    }

    private static function read(Request $request, string $name): ?string
    {
        $value = $request->cookies->get($name);

        return is_string($value) && preg_match('/^[a-f0-9]{32}$/', $value) ? $value : null;
    }

    private static function fresh(): string
    {
        return bin2hex(random_bytes(16));
    }
}
