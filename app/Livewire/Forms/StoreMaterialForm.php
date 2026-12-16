<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCatalogFormValidation;
use App\Models\Material;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Form;

/**
 * Validate material fields and persist a new material record.
 */
class StoreMaterialForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCatalogFormValidation;

    /**
     * The material name provided by the user.
     */
    public string $name = '';

    /**
     * Validate the input and persist a new material record.
     */
    public function store(): void
    {
        $this->authorizeModuleAction('tambah', 'bahan');

        $this->name = trim($this->name);

        Material::query()->create($this->validate());
    }

    /**
     * Get the validation rules for the material form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->catalogRules();
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->catalogMessages('bahan');
    }
}
