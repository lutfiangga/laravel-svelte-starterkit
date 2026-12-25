<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * @extends BaseService<User>
 */
class UserService extends BaseService
{
    /**
     * An empty password on the edit form means "keep the current one".
     */
    protected function beforeSave(BaseModel $record, array $data): array
    {
        return array_filter($data, fn (mixed $value, string $key): bool => $key !== 'password' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }

    protected function afterSave(BaseModel $record, array $data): void
    {
        // The session is checked against the password hash; without this, changing your own signs you out too.
        if ($record->is(auth()->user())) {
            auth()->setUser($record);
        }

        if (array_key_exists('roles', $data)) {
            $before = $record->roles()->pluck('name')->sort()->values()->all();
            $record->syncRoles($data['roles']);

            if ($before !== $record->roles()->pluck('name')->sort()->values()->all()) {
                Activity::record('updated', $record, ['roles']);
            }
        }
    }

    /**
     * Refusing your own account also guarantees that one admin always remains.
     */
    public function delete(BaseModel $record): void
    {
        if ($record->is(auth()->user())) {
            throw ValidationException::withMessages(['form' => 'Kamu tidak bisa menghapus akunmu sendiri.']);
        }

        parent::delete($record);
    }
}
