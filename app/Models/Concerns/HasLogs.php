<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Soft delete plus who/device/IP stamps, for any table created with $table->logs().
 */
trait HasLogs
{
    use SoftDeletes;

    public static function bootHasLogs(): void
    {
        // Block bodies on purpose: a returned value would stop the model's other listeners.
        static::creating(function (self $model): void {
            $model->forceFill([...self::logStamp('created'), ...self::logStamp('updated')]);
        });

        static::updating(function (self $model): void {
            $model->forceFill(self::logStamp('updated'));
        });

        static::softDeleted(function (self $model): void {
            $model->newModelQuery()->whereKey($model->getKey())->update(self::logStamp('updated'));
        });
    }

    public function initializeHasLogs(): void
    {
        $this->mergeCasts(['deleted' => 'boolean']);
        $this->mergeHidden([
            'deleted', 'deleted_at',
            'created_op', 'created_pc', 'created_ip',
            'updated_op', 'updated_pc', 'updated_ip',
        ]);
    }

    /**
     * The database computes "deleted" and rejects any insert that sets it.
     *
     * @param  array<int, string>|null  $except
     */
    public function replicate(?array $except = null): static
    {
        return parent::replicate([...($except ?? []), 'deleted']);
    }

    /**
     * @return array<string, string|null>
     */
    private static function logStamp(string $prefix): array
    {
        $userId = auth()->id();

        return [
            "{$prefix}_op" => $userId === null ? null : (string) $userId,
            "{$prefix}_pc" => self::deviceLabel((string) request()->userAgent()),
            "{$prefix}_ip" => request()->ip(),
        ];
    }

    /**
     * Shorten a user agent to fit the 20 character column, e.g. "Chrome/Windows".
     */
    public static function deviceLabel(string $userAgent): ?string
    {
        // Order matters: Edge and Opera also say "Chrome", Chrome also says "Safari", Android also says "Linux".
        $browser = self::firstMatch($userAgent, ['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system = self::firstMatch($userAgent, ['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']);

        return implode('/', array_filter([$browser, $system])) ?: (Str::substr($userAgent, 0, 20) ?: null);
    }

    /**
     * @param  array<string, string>  $labels
     */
    private static function firstMatch(string $userAgent, array $labels): ?string
    {
        foreach ($labels as $needle => $label) {
            if (str_contains($userAgent, $needle)) {
                return $label;
            }
        }

        return null;
    }
}
