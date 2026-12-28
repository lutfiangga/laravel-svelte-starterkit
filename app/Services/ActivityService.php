<?php

namespace App\Services;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Who changed what, in storage/logs/activities: one file a month, so the database does not grow with every click.
 */
class ActivityService
{
    public const array ACTIONS = [
        'login' => 'Masuk',
        'created' => 'Menambah',
        'updated' => 'Mengubah',
        'deleted' => 'Menghapus',
        'restored' => 'Mengembalikan',
        'purged' => 'Menghapus permanen',
        'exported' => 'Mengekspor',
    ];

    /** shortcut: the panel reads only the newest part, about 5,000 activities; read per month when people need older ones */
    private const int MAX_BYTES = 2_000_000;

    /**
     * Only for signed-in users; guests and console commands leave no entry.
     *
     * @param  Model|string  $subject  A string for what has no table, such as this log itself.
     * @param  list<string>|null  $fields  Names of what changed.
     */
    public static function record(string $action, Model|string $subject, ?array $fields = null): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        $title = match (true) {
            is_string($subject) => '',
            $subject instanceof BaseModel => $subject->title(),
            default => (string) $subject->getAttribute('name'),
        };

        $entry = [
            'id' => (string) Str::ulid(),
            'at' => now()->toIso8601String(),
            'user_id' => (string) $user->id,
            // Kept here too, so it is still known who did it once that account is deleted for good.
            'user' => Str::squish($user->name),
            'ip' => request()->ip(),
            'action' => $action,
            'subject' => is_string($subject) ? $subject : Str::kebab(class_basename($subject)),
            'subject_id' => is_string($subject) ? null : $subject->getKey(),
            // Squished, because the log formatter turns a line break into a real one, and an entry is one line.
            'title' => Str::limit(Str::squish($title), 140),
            'fields' => $fields ?? [],
        ];

        // A change that is rolled back never happened, and a full disk must not undo one that did.
        DB::afterCommit(fn () => rescue(fn () => self::write($entry)));
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    public static function write(array $entry): void
    {
        Log::channel('activity')->info(json_encode($entry, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Newest first.
     *
     * @return Collection<int, covariant array<string, mixed>> id, created_at, user, action, action_label, subject, subject_label, title, fields
     */
    public function entries(): Collection
    {
        return collect($this->lines())
            ->map(fn (string $line): mixed => json_decode($line, true))
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->reverse()
            ->sortByDesc('at')
            ->values()
            ->map(fn (array $entry): array => [
                'id' => $entry['id'],
                'created_at' => $entry['at'],
                'user' => $entry['user'],
                'action' => $entry['action'],
                'action_label' => self::ACTIONS[$entry['action']] ?? $entry['action'],
                'subject' => $entry['subject'],
                'subject_label' => config("admin.modules.{$entry['subject']}.label", $entry['subject']),
                'title' => $entry['title'],
                'fields' => implode(', ', $entry['fields']),
            ]);
    }

    /**
     * @return list<string> What was written, without the time that the log puts in front.
     */
    private function lines(): array
    {
        $files = glob(Str::replaceEnd('.log', '-*.log', (string) config('logging.channels.activity.path'))) ?: [];
        $content = '';

        foreach (array_reverse($files) as $file) {
            $room = self::MAX_BYTES - strlen($content);

            if ($room <= 0) {
                break;
            }

            $content = file_get_contents($file, offset: max(0, (int) filesize($file) - $room))."\n".$content;
        }

        preg_match_all('/^\[[^\]]+\] \w+\.INFO: (\{.*\})\s*$/m', $content, $matches);

        return $matches[1];
    }
}
