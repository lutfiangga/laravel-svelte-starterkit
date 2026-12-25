<?php

/*
|--------------------------------------------------------------------------
| Captcha
|--------------------------------------------------------------------------
|
| Off while the site key and the secret key are both empty: no widget, no
| check. With keys, every form that uses captchaRules() asks for it.
|
*/

return [

    // "turnstile" (Cloudflare) or "recaptcha" (Google, v2 checkbox)
    'driver' => env('CAPTCHA_DRIVER', 'turnstile'),

    'site_key' => env('CAPTCHA_SITE_KEY'),

    'secret_key' => env('CAPTCHA_SECRET_KEY'),

    'drivers' => [
        'turnstile' => [
            'verify' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'script' => 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onCaptchaReady',
            'global' => 'turnstile',
            'origins' => ['https://challenges.cloudflare.com'],
        ],
        'recaptcha' => [
            'verify' => 'https://www.google.com/recaptcha/api/siteverify',
            'script' => 'https://www.google.com/recaptcha/api.js?render=explicit&onload=onCaptchaReady',
            'global' => 'grecaptcha',
            'origins' => ['https://www.google.com', 'https://www.gstatic.com'],
        ],
    ],

];
