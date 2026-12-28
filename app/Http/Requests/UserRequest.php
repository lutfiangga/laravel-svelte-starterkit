<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksPassword;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends BaseRequest
{
    use ChecksPassword;

    public function rules(): array
    {
        // Your own email and password change on the account page, which asks for the current password first.
        if ($this->isSelf()) {
            return [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['sometimes', Rule::in([$this->user()?->email])],
                'password' => ['prohibited'],
            ];
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->recordId())],
            'password' => [$this->recordId() === null ? 'required' : 'nullable', 'string', 'max:255', Password::default()],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::in(self::assignableRoles($this->user()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama pengguna.',
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Alamat email belum benar. Contoh: nama@email.com.',
            'email.in' => 'Ganti emailmu sendiri lewat Akun saya.',
            'password.prohibited' => 'Ganti kata sandimu sendiri lewat Akun saya.',
            'email.unique' => 'Email ini sudah dipakai, termasuk oleh pengguna yang terhapus.',
            'password.required' => 'Isi kata sandi awal.',
            ...$this->passwordMessages(),
            'roles.*.in' => 'Kamu tidak bisa memberikan peran ini.',
        ];
    }

    /**
     * No role ticked sends nothing, which means "remove all". Your own roles never change here.
     */
    public function payload(): array
    {
        $data = parent::payload();
        unset($data['roles']);

        return $this->isSelf()
            ? $data
            : [...$data, 'roles' => $this->validated('roles', [])];
    }

    private function isSelf(): bool
    {
        return $this->recordId() === (string) $this->user()?->getAuthIdentifier();
    }

    /**
     * Only roles that hold nothing the user lacks, so nobody can promote past their own access.
     *
     * @return list<string>
     */
    public static function assignableRoles(User $user): array
    {
        return array_values(Role::with('permissions')->orderBy('name')->get()
            ->filter(fn (Role $role): bool => $user->isAdmin()
                || ($role->name !== User::ADMIN_ROLE && $user->holdsAll($role->permissions->pluck('name'))))
            ->pluck('name')
            ->all());
    }
}
