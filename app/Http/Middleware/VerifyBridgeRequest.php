<?php

namespace App\Http\Middleware;

use App\Bridge\BridgeSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /api/bridge/v1/*: only the Marketing Engine, signing with the
 * shared BRIDGE_SECRET, may call it.
 */
class VerifyBridgeRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('bridge.secret');

        if (! config('bridge.enabled') || $secret === '') {
            return response()->json(['message' => 'Bridge is disabled.', 'code' => 'bridge_disabled'], 503);
        }

        $allowedIps = config('bridge.allowed_ips', []);
        if ($allowedIps !== [] && ! in_array($request->ip(), $allowedIps, true)) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'bridge_ip_denied'], 403);
        }

        $valid = BridgeSignature::verify(
            $secret,
            $request->header(BridgeSignature::TIMESTAMP_HEADER),
            $request->header(BridgeSignature::SIGNATURE_HEADER),
            $request->method(),
            $request->getRequestUri(),
            (string) $request->getContent(),
            (int) config('bridge.max_skew', 300),
        );

        if (! $valid) {
            return response()->json(['message' => 'Invalid bridge signature.', 'code' => 'bridge_bad_signature'], 401);
        }

        return $next($request);
    }
}
