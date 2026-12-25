<?php

use App\Models\User;
use App\Services\TwoFactorService;

/** "12345678901234567890", the example key of RFC 6238, in base32. */
const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

it('agrees with the examples of RFC 6238', function (int $time, string $code) {
    $this->travelTo(now()->setTimestamp($time));

    expect(app(TwoFactorService::class)->enable(User::factory()->create(), RFC_SECRET, $code))->toHaveCount(8);
})->with([[59, '287082'], [1111111109, '081804'], [1234567890, '005924'], [20000000000, '353130']]);

it('accepts a clock that is slightly off, but no older code', function (int $seconds, bool $accepted) {
    $this->travelTo(now()->setTimestamp(1111111109 + $seconds));

    expect(app(TwoFactorService::class)->enable(User::factory()->create(), RFC_SECRET, '081804') !== null)->toBe($accepted);
})->with([[30, true], [-30, true], [90, false], [-90, false]]);
