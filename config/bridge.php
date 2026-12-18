<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Marketing Engine Bridge
    |--------------------------------------------------------------------------
    |
    | Mirrors Content + Applications data to the P23 Marketing Engine and lets
    | it run dashboard actions through /api/bridge/v1. Both directions are
    | signed with the same shared secret (HMAC-SHA256).
    |
    | BRIDGE_ENABLED=false turns the whole thing off (no outbox writes, the
    | bridge API answers 503).
    |
    */

    'enabled' => (bool) env('BRIDGE_ENABLED', false),

    'secret' => env('BRIDGE_SECRET'),

    // Marketing engine endpoint that receives pushed changes.
    'webhook_url' => env('BRIDGE_WEBHOOK_URL'),

    // Max age (seconds) of a signed request before it is rejected as a replay.
    'max_skew' => (int) env('BRIDGE_MAX_SKEW', 300),

    // Optional comma-separated list of IPs allowed to call the bridge API.
    'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('BRIDGE_ALLOWED_IPS', ''))))),

    // Try to deliver queued changes right after the HTTP response is sent,
    // so mirroring is near real-time even if cron is slow or missing.
    'flush_on_terminate' => (bool) env('BRIDGE_FLUSH_ON_TERMINATE', true),

    'batch_size' => (int) env('BRIDGE_BATCH_SIZE', 100),

    'timeout' => (int) env('BRIDGE_TIMEOUT', 10),

    // After this many failed deliveries a change is marked failed
    // (the marketing engine's reconciliation pull still picks it up).
    'max_attempts' => (int) env('BRIDGE_MAX_ATTEMPTS', 12),

    // Max records per page on the pull API.
    'page_size' => (int) env('BRIDGE_PAGE_SIZE', 500),

];
