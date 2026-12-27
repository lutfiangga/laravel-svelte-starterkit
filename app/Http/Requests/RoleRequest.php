<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;

class RoleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::notIn([User::ADMIN_ROLE]), Rule::unique('roles')->ignore($this->route('role'))],
            'is_default' => ['array'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($this->user()->getAssignablePermissions())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama peran.',
            'name.unique' => 'Nama peran ini sudah ada.',
            'name.not_in' => 'Nama ini dipakai sistem. Pilih nama lain.',
            'permissions.*.in' => 'Kamu tidak bisa memberikan izin yang tidak kamu miliki.',
        ];
    }
}
