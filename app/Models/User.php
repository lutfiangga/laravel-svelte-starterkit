<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * Same parts as Laravel's own User class, on top of BaseModel.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property string|null $two_factor_secret
 * @property int|null $two_factor_step
 * @property list<string>|null $two_factor_codes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_step', 'two_factor_codes'])]
class User extends BaseModel implements AuthenticatableContract, AuthorizableContract, CanResetPasswordContract, MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use Authenticatable, Authorizable, CanResetPassword, HasFactory, HasRoles, MustVerifyEmail, Notifiable;

    /** Holds every permission, see AppServiceProvider. */
    public const string ADMIN_ROLE = 'admin';

    protected array $searchable = ['name', 'email'];

    protected array $sortable = ['name', 'email'];

    protected array $listWith = ['roles'];

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ADMIN_ROLE);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null;
    }

    /**
     * Whether this user already holds everything the names stand for, so passing them on gives away nothing new.
     *
     * @param  iterable<string>  $permissions
     */
    public function holdsAll(iterable $permissions): bool
    {
        return $this->isAdmin()
            || collect($permissions)->diff($this->getAllPermissions()->pluck('name'))->isEmpty();
    }

    /**
     * @return list<string>
     */
    public function getAssignablePermissions(): array
    {
        $permissions = $this->isAdmin() ? Permission::query()->get() : $this->getAllPermissions();

        return array_values($permissions->pluck('name')->all());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_codes' => 'array',
        ];
    }
}
