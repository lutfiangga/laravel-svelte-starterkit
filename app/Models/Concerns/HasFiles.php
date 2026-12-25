<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes uploaded files from the server when they are replaced or their record is deleted, soft deletes included.
 *
 * Runs on model events: a mass delete such as Model::where(...)->delete() skips it, so delete through the service.
 */
trait HasFiles
{
    /**
     * Upload columns and the disk each one lives on: "local" is private, "public" is reachable by URL.
     *
     * @return array<string, 'local'|'public'>
     */
    public function fileDisks(): array
    {
        return [];
    }

    public static function bootHasFiles(): void
    {
        static::updated(function (self $model): void {
            foreach ($model->fileDisks() as $field => $disk) {
                if ($model->wasChanged($field)) {
                    self::deleteFileAfterCommit($disk, $model->getPrevious()[$field] ?? null);
                }
            }
        });

        static::deleted(function (self $model): void {
            foreach ($model->fileDisks() as $field => $disk) {
                self::deleteFileAfterCommit($disk, $model->getAttribute($field));
            }
        });
    }

    /**
     * Wait for the commit, so a rolled back transaction never leaves a record without its file.
     */
    private static function deleteFileAfterCommit(string $disk, ?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => Storage::disk($disk)->delete($path));
        }
    }
}
