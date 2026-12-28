<?php

namespace App\Http\Resources;

use App\Models\FirewallEvent;
use Illuminate\Http\Request;

class FirewallEventResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return $this->resource->only(['ip', 'reason', 'method', 'path', 'country', 'region', 'city', 'latitude', 'longitude']) + ['device' => $this->device((string) $this->resource->user_agent)];
    }

    /**
     * Every browser also names the ones it descends from, so only the real one is shown. Tools and bots keep their own words.
     */
    private function device(string $userAgent): string
    {
        return preg_match('/bot|crawl|spider|scan|headless|compatible;/i', $userAgent) || ! preg_match('/Edg|OPR|Firefox|FxiOS|CriOS|Chrome|Safari/', $userAgent)
            ? $userAgent
            : str_replace('/', ' di ', (string) FirewallEvent::deviceLabel($userAgent));
    }
}
