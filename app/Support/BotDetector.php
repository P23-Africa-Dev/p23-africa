<?php

namespace App\Support;

use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

/**
 * Decides whether a request (or a stored user agent) comes from a bot,
 * script or monitor rather than a person using a browser.
 */
class BotDetector
{
    private const PATTERN = '/curl|wget|python|httpclient|http-client|go-http|java\/|okhttp|axios|node-fetch|undici|libwww|scrapy|headless|phantomjs|puppeteer|playwright|selenium|bot\b|bot\/|crawl|spider|slurp|monitor|uptime|pingdom|lighthouse|preview|facebookexternalhit|semrush|ahrefs|guzzle|postman|insomnia/i';

    public static function isBot(Request $request): bool
    {
        if ($request->isMethod('HEAD')) {
            return true;
        }

        return self::isBotUserAgent($request->userAgent());
    }

    public static function isBotUserAgent(?string $userAgent): bool
    {
        $userAgent = trim((string) $userAgent);
        if ($userAgent === '') {
            return true;
        }

        if (preg_match(self::PATTERN, $userAgent)) {
            return true;
        }

        // Real browsers always identify as "Mozilla/5.0 (...)" today.
        if (!str_starts_with($userAgent, 'Mozilla/')) {
            return true;
        }

        try {
            return (new Agent(null, $userAgent))->isRobot($userAgent);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
