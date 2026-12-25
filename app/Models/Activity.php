<?php

namespace App\Models;

use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'action', 'subject', 'subject_id', 'title', 'fields'])]
class Activity extends BaseModel
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory, Prunable;

    public const array ACTIONS = [
        'login' => 'Masuk',
        'created' => 'Menambah',
        'updated' => 'Mengubah',
        'deleted' => 'Menghapus',
        'restored' => 'Mengembalikan',
        'purged' => 'Menghapus permanen',
        'exported' => 'Mengekspor',
    ];

    protected array $searchable = ['title'];

    protected array $filterable = ['action', 'subject'];

    protected array $sortable = ['action', 'subject', 'title'];

    protected array $listWith = ['user'];

    /**
     * Only for signed-in users; guests and console commands leave no entry.
     *
     * @param  list<string>|null  $fields  Names of what changed.
     */
    public static function record(string $action, Model $subject, ?array $fields = null): void
    {
        if (! auth()->check() || $subject instanceof self) {
            return;
        }

        self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject' => Str::kebab(class_basename($subject)),
            'subject_id' => $subject->getKey(),
            'title' => Str::limit($subject instanceof BaseModel ? $subject->title() : (string) $subject->getAttribute('name'), 140),
            'fields' => $fields,
        ]);
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->withTrashed()->where('created_at', '<', now()->subYear());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fields' => 'array'];
    }
}
