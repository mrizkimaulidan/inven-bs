<?php

namespace App\Livewire\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Provide shared validation rules, messages, and string normalization for catalog forms.
 */
trait HasCatalogFormValidation
{
    /**
     * Build validation rules for catalog name and optional description fields.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function catalogRules(bool $withDescription = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:255'],
        ];

        if ($withDescription) {
            $rules['description'] = ['nullable', 'string'];
        }

        return $rules;
    }

    /**
     * Build Indonesian validation messages for a catalog resource label.
     *
     * @return array<string, string>
     */
    protected function catalogMessages(string $label, bool $withDescription = false): array
    {
        $messages = [
            'name.required' => "Nama {$label} wajib diisi!",
            'name.min' => "Nama {$label} minimal :min karakter!",
            'name.max' => "Nama {$label} maksimal :max karakter!",
        ];

        if ($withDescription) {
            $messages['description.string'] = "Deskripsi {$label} harus berupa teks!";
        }

        return $messages;
    }

    /**
     * Trim a nullable string and convert empty strings to null.
     */
    protected function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
