<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When ClickTracker recorded a visit for this request, add a small script that
 * reports how long the page was actually visible (js/page-time.js).
 */
class InjectPageTimeTracker
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $visitId = $request->attributes->get('page_visit_id');
        if (!$visitId || $response->getStatusCode() !== 200) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (!is_string($content) || ($position = strripos($content, '</body>')) === false) {
            return $response;
        }

        $script = sprintf(
            '<script src="%s" data-visit="%d" data-sig="%s" data-token="%s" data-endpoint="%s" defer></script>',
            e(asset('js/page-time.js') . '?v=1'),
            (int) $visitId,
            e(PageVisit::timeSignature((int) $visitId)),
            e(csrf_token()),
            e(url('/track-advanced'))
        );

        $response->setContent(substr_replace($content, $script . "\n", $position, 0));

        return $response;
    }
}
