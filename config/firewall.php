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

    // Where Cloudflare connects from, see https://www.cloudflare.com/ips. Works by itself, also without Cloudflare.
    'cloudflare' => [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],

    // Behind another proxy, list its addresses (comma separated). Without this every visitor seems to
    // share the proxy's IP, and one attacker could get everybody blocked.
    'trusted_proxies' => array_filter(explode(',', (string) env('TRUSTED_PROXIES', ''))),

    // Requests per minute per IP before it gets "429 Too Many Requests"; twice as many blocks it for a while.
    // Offices share one IP, so keep this generous. Files in public/ do not count.
    'max_requests_per_minute' => 300,

    // An IP that keeps guessing passwords this many times within the window is blocked for a while. For WAF rules the
    // action of the rule decides; "Blokir IP sementara" lasts as long as block_minutes.
    'max_strikes' => 10,
    'window_minutes' => 10,
    'block_minutes' => 60,

];
