<?php

namespace App\Models\Concerns;

use App\Services\ActivityService;

/**
 * Writes who changed what to the activity log. Field names only, never their values.
 */
trait HasActivity
{
    /** Columns that change on their own and say nothing about what the user did. */
    private const array SILENT_COLUMNS = ['email_hash', 'updated_at', 'updated_op', 'updated_pc', 'updated_ip', 'deleted_at', 'remember_token'];

    public static function bootHasActivity(): void
    {
        static::created(function (self $model): void {
            ActivityService::record('created', $model);
        });

        static::updated(function (self $model): void {
            $fields = array_values(array_diff(array_keys($model->getChanges()), self::SILENT_COLUMNS));

            if ($fields !== []) {
                ActivityService::record('updated', $model, $fields);
            }
        });

        static::softDeleted(function (self $model): void {
            ActivityService::record('deleted', $model);
        });

        static::restored(function (self $model): void {
            ActivityService::record('restored', $model);
        });

        static::forceDeleted(function (self $model): void {
            ActivityService::record('purged', $model);
        });
    }

    /**
     * How people recognise this record in the log.
     */
    public function title(): string
    {
        return (string) ($this->getAttribute('name') ?? '');
    }
}
