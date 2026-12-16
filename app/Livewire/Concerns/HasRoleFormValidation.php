<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Provide shared validation rules and messages for role and permission forms.
 */
trait HasRoleFormValidation
{
    /**
     * Get the validation rules for the role and permission form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function roleRules(?int $ignoreId = null): array
    {
        $uniqueRule = $ignoreId !== null
            ? Rule::unique('roles', 'name')->ignore($ignoreId)
            : 'unique:roles,name';

        return [
            'name' => ['required', 'string', 'min:3', 'max:255', $uniqueRule],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function roleMessages(): array
    {
        return [
            'name.required' => 'Nama peran wajib diisi!',
            'name.string' => 'Nama peran harus berupa teks!',
            'name.min' => 'Nama peran minimal :min karakter!',
            'name.max' => 'Nama peran maksimal :max karakter!',
            'name.unique' => 'Nama peran sudah digunakan!',
            'permissions.required' => 'Hak akses wajib dipilih minimal satu!',
            'permissions.array' => 'Hak akses tidak valid!',
            'permissions.min' => 'Hak akses minimal :min dipilih!',
            'permissions.*.string' => 'Hak akses tidak valid!',
            'permissions.*.exists' => 'Hak akses tidak ditemukan!',
        ];
    }
}
