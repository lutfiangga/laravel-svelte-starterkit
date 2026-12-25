<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application firewall
    |--------------------------------------------------------------------------
    |
    | Checks the address, query string and user agent of every request against the
    | rules in the panel, Keamanan > Aturan WAF. Form contents are not
    | scanned: Eloquent and Svelte already make them harmless, and people may
    | write about SQL or HTML. This adds to the hosting's ModSecurity and
    | does not replace it.
    |
    */

    // Locked out by a rule of your own? Set FIREWALL_ENABLED=false in .env, fix the rule, then remove the line again.
    'enabled' => env('FIREWALL_ENABLED', true),

    // Behind Cloudflare or another proxy, list its addresses (comma separated). Without this every visitor seems to
    // share the proxy's IP, and one attacker could get everybody blocked.
    'trusted_proxies' => array_filter(explode(',', (string) env('TRUSTED_PROXIES', ''))),

    // Requests per minute per IP before it gets "429 Too Many Requests"; twice as many blocks it for a while.
    // Offices share one IP, so keep this generous. Files in public/ do not count.
    'max_requests_per_minute' => 300,

    // An IP with this many suspicious requests within the window is blocked for a while.
    'max_strikes' => 10,
    'window_minutes' => 10,
    'block_minutes' => 60,

];
