<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Provide shared validation rules and messages for user create and update forms.
 */
trait HasUserFormValidation
{
    /**
     * Get the validation rules for user forms.
     *
     * @return array<string, list<mixed>>
     */
    protected function userRules(?int $ignoreId = null): array
    {
        $isUpdate = $ignoreId !== null;

        return [
            'role_id' => [
                'required',
                'integer',
                'exists:roles,id',
            ],
            'name' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                $isUpdate
                    ? Rule::unique('users', 'email')->ignore($ignoreId)
                    : 'unique:users,email',
            ],
            'password' => $isUpdate
                ? ['nullable', 'string', Password::min(8), 'confirmed']
                : ['required', 'string', Password::min(8)],
            'password_confirmation' => $isUpdate
                ? ['nullable', 'string']
                : ['required', 'string', 'same:password'],
        ];
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function userMessages(): array
    {
        return [
            'role_id.required' => 'Peran wajib dipilih!',
            'role_id.integer' => 'Peran tidak valid!',
            'role_id.exists' => 'Peran yang dipilih tidak terdaftar!',

            'name.required' => 'Nama lengkap wajib diisi!',
            'name.string' => 'Nama lengkap harus berupa teks!',
            'name.min' => 'Nama lengkap minimal :min karakter!',
            'name.max' => 'Nama lengkap maksimal :max karakter!',

            'email.required' => 'Alamat email wajib diisi!',
            'email.string' => 'Alamat email harus berupa teks!',
            'email.email' => 'Format alamat email tidak valid!',
            'email.max' => 'Alamat email maksimal :max karakter!',
            'email.unique' => 'Alamat email sudah terdaftar!',

            'password.required' => 'Kata sandi wajib diisi!',
            'password.string' => 'Kata sandi harus berupa teks!',
            'password.min' => 'Kata sandi minimal :min karakter!',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok!',

            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi!',
            'password_confirmation.string' => 'Konfirmasi kata sandi harus berupa teks!',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok!',
        ];
    }
}
