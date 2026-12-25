<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SystemLogService
{
    /** Log::info('[sukses] Cadangan selesai') is shown as a success; Laravel itself has no such level. */
    private const string SUCCESS_PREFIX = '[sukses] ';

    /** Only the end of the file is read, so a huge log cannot exhaust memory. */
    private const int MAX_BYTES = 1_000_000;

    /**
     * Newest first. Stack traces and context stay on the server because they can hold passwords or keys.
     *
     * @return Collection<int, array{id: string, created_at: string, level: string, message: string}>
     */
    public function entries(): Collection
    {
        $files = collect(glob(storage_path('logs/laravel*.log')) ?: [])->sortByDesc(fn (string $file): int => (int) filemtime($file));
        $file = $files->first();

        if ($file === null) {
            return collect();
        }

        $content = (string) file_get_contents($file, offset: max(0, (int) filesize($file) - self::MAX_BYTES));
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[T ][\d:.+\-]+)\] \w+\.(\w+): (.*)$/m', mb_scrub($content), $matches, PREG_SET_ORDER);

        return collect($matches)->map(fn (array $match, int $index): array => [
            'id' => (string) ($index + 1),
            'created_at' => $match[1],
            'level' => str_starts_with($match[3], self::SUCCESS_PREFIX) ? 'success' : Str::lower($match[2]),
            // Database errors end with the full query, values included: emails, password hashes.
            'message' => Str::limit(trim(Str::before(Str::before(Str::chopStart($match[3], self::SUCCESS_PREFIX), ' {"'), ' (Connection: ')), 300),
        ])->reverse()->values();
    }
}
