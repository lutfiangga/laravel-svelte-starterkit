<?php

namespace App\Services;

use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\WafRule;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

class FirewallService
{
    private const string CACHE_KEY = 'firewall-rules';

    private const string WAF_CACHE_KEY = 'waf-rules-with-action';

    /** Caps what one attacker can write to the database. */
    private const int MAX_EVENTS_PER_MINUTE = 20;

    /** A WAF rule decides on the start of the request, so only this many characters are matched against it. */
    private const int MAX_SUBJECT = 4096;

    /**
     * Who to count. One IPv6 customer gets a whole /64 network, so counting single addresses would let one person
     * start over 18 quintillion times.
     */
    public static function visitor(string $ip): string
    {
        $bytes = (string) @inet_pton($ip);

        // ::ffff:1.2.3.4 is an IPv4 address written as IPv6.
        if (strlen($bytes) !== 16 || str_starts_with($bytes, str_repeat("\0", 10)."\xff\xff")) {
            return $ip;
        }

        return inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8)).'/64';
    }

    /**
     * Runs before anything expensive. This stops scripts and small floods; a real DDoS has to be stopped before it
     * reaches PHP, at the host or a service such as Cloudflare.
     */
    public function isFlooding(Request $request): bool
    {
        $ip = (string) $request->ip();
        $visitor = self::visitor($ip);
        $limit = (int) config('firewall.max_requests_per_minute');

        // The default (fast) cache on purpose: a few requests miscounted do not matter here.
        $requests = rescue(fn (): int => (new CacheRateLimiter(Cache::store()))->hit("firewall-flood:{$visitor}", 60), 0);

        if ($requests <= $limit || $this->ruleFor($ip) === 'allow') {
            return false;
        }

        if ($requests === $limit * 2) {
            rescue(fn () => $this->block($ip, 'Membanjiri server'));
        }

        return true;
    }

    /**
     * The address this visitor is blocked by: their own, or the other one their browser used, see RememberNetworks.
     */
    public function blockedAddress(Request $request): ?string
    {
        $ip = (string) $request->ip();

        if ($this->ruleFor($ip) === 'allow') {
            return null;
        }

        return array_find([$ip, ...$request->attributes->get('networks', [])], fn (string $address): bool => $this->ruleFor($address) === 'block');
    }

    public function refuses(Request $request): bool
    {
        if ($this->blockedAddress($request) !== null) {
            return true;
        }

        if ($this->ruleFor((string) $request->ip()) === 'allow') {
            return false;
        }

        $rule = $this->suspicion($request);

        if ($rule === null) {
            return false;
        }

        $this->report($request, $rule['name'], $rule['action']);

        return true;
    }

    /**
     * Write the attempt down and treat the IP as the WAF rule says. Without one it is blocked when it keeps going.
     *
     * @param  string|null  $action  One of WafRule::ACTIONS.
     */
    public function report(Request $request, string $reason, ?string $action = null): void
    {
        $ip = (string) $request->ip();
        $visitor = self::visitor($ip);

        // A firewall that cannot write must not take the site down with it.
        rescue(function () use ($request, $reason, $action, $ip, $visitor): void {
            if (RateLimiter::attempt("firewall-log:{$visitor}", self::MAX_EVENTS_PER_MINUTE, fn (): bool => true)) {
                FirewallEvent::create([
                    'ip' => $ip,
                    'reason' => $reason,
                    'method' => $request->method(),
                    'path' => Str::limit(mb_scrub($request->getRequestUri()), 250),
                    'user_agent' => Str::limit(mb_scrub((string) $request->userAgent()), 250) ?: null,
                    ...$request->attributes->get('location', []),
                ]);
            }

            if ($action !== null) {
                if ($action !== 'refuse') {
                    $this->block($ip, $reason, forever: $action === 'ban');
                }

                return;
            }

            $strikes = RateLimiter::hit("firewall-strikes:{$visitor}", config('firewall.window_minutes') * 60);

            if ($strikes >= config('firewall.max_strikes')) {
                $this->block($ip, $reason);
            }
        });
    }

    public function forgetRules(): void
    {
        // Not before the change is final, or a visitor in between puts the old rules back for five minutes.
        DB::afterCommit(function (): void {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::WAF_CACHE_KEY);
        });
    }

    /**
     * "allow" wins over "block", so a trusted address stays reachable inside a blocked range.
     */
    private function ruleFor(string $ip): ?string
    {
        /** @var list<array{ip: string, action: string, until: int|null}> $rules */
        $rules = rescue(fn (): array => Cache::remember(self::CACHE_KEY, 300, fn (): array => array_values(FirewallRule::query()
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get()
            ->map(fn (FirewallRule $rule): array => ['ip' => $rule->ip, 'action' => $rule->action, 'until' => $rule->expires_at?->getTimestamp()])
            ->all())), []);

        $matches = array_column(array_filter($rules, fn (array $rule): bool => ($rule['until'] === null || $rule['until'] > now()->getTimestamp())
            && IpUtils::checkIp($ip, $rule['ip'])), 'action');

        return match (true) {
            in_array('allow', $matches, true) => 'allow',
            $matches !== [] => 'block',
            default => null,
        };
    }

    /**
     * The WAF rule this request matches, if any.
     *
     * @return array{name: string, action: string, target: string, expression: string}|null
     */
    private function suspicion(Request $request): ?array
    {
        $address = $request->getRequestUri();

        // Searching the attack list for "/.env" is not an attack. Search text only ever reaches the database as a bound value.
        if ($request->is('app/*')) {
            $address = (string) preg_replace('/([?&]search=)[^&]*/', '$1', $address);
        }

        // Decoded twice, because "%252e" is a common way around a filter that decodes once.
        // Capped first: a rule decides on the start of the input, it is never fed an unbounded string.
        $subjects = [
            'address' => Str::limit(rawurldecode(urldecode($address)), self::MAX_SUBJECT, ''),
            'user_agent' => Str::limit((string) $request->userAgent(), self::MAX_SUBJECT, ''),
        ];

        foreach ($this->wafRules() as $rule) {
            if (preg_match($rule['expression'], $subjects[$rule['target']] ?? '') === 1) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * @return list<array{name: string, action: string, target: string, expression: string}>
     */
    private function wafRules(): array
    {
        return rescue(fn (): array => Cache::remember(self::WAF_CACHE_KEY, 300, fn (): array => array_values(WafRule::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(fn (WafRule $rule): array => [
                'name' => $rule->name,
                'action' => $rule->action,
                'target' => $rule->target,
                'expression' => WafRule::expression($rule->type, $rule->pattern),
            ])
            ->all())), []);
    }

    private function block(string $ip, string $reason, bool $forever = false): void
    {
        if ($this->isLocal($ip) || $this->ruleFor($ip) !== null) {
            return;
        }

        // An earlier block that has run out starts again, so the list keeps one row per attacker.
        FirewallRule::query()->updateOrCreate(['ip' => $ip, 'action' => 'block'], [
            'reason' => "Otomatis: {$reason}",
            'expires_at' => $forever ? null : now()->addMinutes(config('firewall.block_minutes')),
        ]);
    }

    private function isLocal(string $ip): bool
    {
        return IpUtils::checkIp($ip, ['127.0.0.0/8', '::1']);
    }
}
