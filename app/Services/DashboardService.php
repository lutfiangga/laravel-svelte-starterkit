<?php

namespace App\Services;

use App\Http\Resources\FirewallEventResource;
use App\Models\ContactMessage;
use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** Attacks are kept for 30 days, so longer ranges would show gaps. */
    public const array RANGES = [7, 14, 30];

    /**
     * The numbers above the chart; one query each, and only what this user may see.
     *
     * @return list<array{key: string, label: string, money: bool, total: int, previous: int, daily: list<array{date: string, total: int}>}>
     */
    public function metrics(User $user, int $days): array
    {
        $metrics = [];

        if ($user->can('order.view')) {
            $paid = Order::query()->whereIn('status', ['paid', 'shipped', 'done']);
            $metrics[] = ['key' => 'revenue', 'label' => 'Pendapatan', 'money' => true, ...$this->perDay($paid, $days, 'sum(total)')];
            $metrics[] = ['key' => 'orders', 'label' => 'Pesanan', 'money' => false, ...$this->perDay(Order::query(), $days)];
        }

        if ($user->can('contact-message.view')) {
            $metrics[] = ['key' => 'messages', 'label' => 'Pesan masuk', 'money' => false, ...$this->perDay(ContactMessage::query(), $days)];
        }

        if ($user->can('firewall-event.view')) {
            $metrics[] = ['key' => 'attacks', 'label' => 'Serangan ditahan', 'money' => false, ...$this->perDay(FirewallEvent::query(), $days)];
        }

        return $metrics;
    }

    /**
     * @return list<array{id: string, number: string, customer: string, total: int, status: string, status_label: string, created_at: string|null}>
     */
    public function latestOrders(): array
    {
        return array_values(Order::query()->latest()->limit(6)->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'customer' => $order->customer,
                'total' => $order->total,
                'status' => $order->status,
                'status_label' => Order::STATUSES[$order->status] ?? $order->status,
                'created_at' => $order->created_at?->toIso8601String(),
            ])->all());
    }

    /**
     * @return list<array{id: string, name: string, message: string, created_at: string|null}>
     */
    public function latestMessages(): array
    {
        return array_values(ContactMessage::query()->latest()->limit(5)->get()
            ->map(fn (ContactMessage $message): array => [
                'id' => $message->id,
                'name' => $message->name,
                'message' => str($message->message)->limit(90)->toString(),
                'created_at' => $message->created_at?->toIso8601String(),
            ])->all());
    }

    /**
     * @return array<string, int> reason => how often, most frequent first
     */
    public function attackReasons(int $days): array
    {
        return FirewallEvent::query()
            ->where('created_at', '>=', $this->start($days))
            ->toBase()
            ->selectRaw('reason, count(*) as total')
            ->groupBy('reason')
            ->orderByDesc('total')
            ->limit(5)
            ->pluck('total', 'reason')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * Where the attacks came from, as far as Cloudflare told us; most attacks first.
     *
     * @return list<array{country: string|null, region: string|null, city: string|null, latitude: float, longitude: float, total: int}>
     */
    public function attackPlaces(int $days): array
    {
        return array_values(FirewallEvent::query()
            ->where('created_at', '>=', $this->start($days))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->toBase()
            ->selectRaw('country, region, city, latitude, longitude, count(*) as total')
            ->groupBy('country', 'region', 'city', 'latitude', 'longitude')
            ->orderByDesc('total')
            // More circles than this only cover each other.
            ->limit(100)
            ->get()
            ->map(fn (object $place): array => [
                'country' => $place->country,
                'region' => $place->region,
                'city' => $place->city,
                'latitude' => (float) $place->latitude,
                'longitude' => (float) $place->longitude,
                'total' => (int) $place->total,
            ])->all());
    }

    /**
     * The newest attacks from one of the places above.
     *
     * @return list<array<string, mixed>>
     */
    public function attacksFrom(float $latitude, float $longitude, int $days): array
    {
        return array_values(FirewallEvent::query()
            ->where('created_at', '>=', $this->start($days))
            ->where('latitude', $latitude)
            ->where('longitude', $longitude)
            ->latest()
            // More dots than this do not fit on the map.
            ->limit(60)
            ->get()
            ->map(fn (FirewallEvent $attack): array => FirewallEventResource::make($attack)->resolve())
            ->all());
    }

    /**
     * The countries of the addresses that are blocked now, known from their last attack.
     *
     * @return list<array{country: string|null, total: int}> most addresses first
     */
    public function blockedCountries(): array
    {
        $blocked = FirewallRule::query()
            ->where('action', 'block')
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->select(['country' => FirewallEvent::query()
                ->select('country')
                ->whereColumn('firewall_events.ip', 'firewall_rules.ip')
                ->whereNotNull('country')
                ->latest()
                ->limit(1)]);

        return array_values(DB::query()->fromSub($blocked, 'blocked')
            ->selectRaw('country, count(*) as total')
            ->groupBy('country')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => ['country' => $row->country, 'total' => (int) $row->total])
            ->all());
    }

    /**
     * This period day by day, plus the total of the period before it to compare with.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $aggregate
     * @return array{total: int, previous: int, daily: list<array{date: string, total: int}>}
     */
    private function perDay(Builder $query, int $days, string $aggregate = 'count(*)'): array
    {
        $start = $this->start($days);
        $totals = $query
            ->where('created_at', '>=', $start->subDays($days))
            ->toBase()
            ->selectRaw("date(created_at) as day, {$aggregate} as amount")
            ->groupBy('day')
            ->pluck('amount', 'day');

        $daily = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->addDays($offset)->toDateString();
            $daily[] = ['date' => $date, 'total' => (int) ($totals[$date] ?? 0)];
        }

        return [
            'total' => array_sum(array_column($daily, 'total')),
            'previous' => (int) $totals->filter(fn (mixed $amount, string $day): bool => $day < $start->toDateString())->sum(),
            'daily' => $daily,
        ];
    }

    private function start(int $days): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays($days - 1);
    }
}
