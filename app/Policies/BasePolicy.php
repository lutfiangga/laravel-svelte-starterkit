<?php

namespace App\Policies;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Asks for one permission per action: ProdukPolicy needs produk.view, produk.create, produk.update, produk.delete
 * and produk.restore; produk.purge, produk.export and produk.import when the module opens them.
 *
 * Works through Laravel's Gate, which spatie/laravel-permission plugs into. A permission nobody defined is refused.
 */
abstract class BasePolicy
{
    /**
     * Override to add a rule, e.g. only the owner: parent::allows(...) && $record?->created_op === (string) $user->id
     *
     * @param  BaseModel|null  $record  Null when the question is about the module, not one record.
     */
    protected function allows(User $user, string $ability, ?BaseModel $record = null): bool
    {
        return $user->can($this->permission($ability));
    }

    protected function permission(string $ability): string
    {
        return Str::kebab(Str::beforeLast(class_basename(static::class), 'Policy')).".{$ability}";
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, ?BaseModel $record = null): bool
    {
        return $this->allows($user, 'view', $record);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, ?BaseModel $record = null): bool
    {
        return $this->allows($user, 'update', $record);
    }

    public function delete(User $user, ?BaseModel $record = null): bool
    {
        return $this->allows($user, 'delete', $record);
    }

    public function purge(User $user, ?BaseModel $record = null): bool
    {
        return $this->allows($user, 'purge', $record);
    }

    public function export(User $user): bool
    {
        return $this->allows($user, 'export');
    }

    public function import(User $user): bool
    {
        return $this->allows($user, 'import');
    }

    public function restore(User $user, ?BaseModel $record = null): bool
    {
        return $this->allows($user, 'restore', $record);
    }
}
