<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCatalogFormValidation;
use App\Models\Material;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Form;

/**
 * Validate material fields and update an existing material record.
 */
class UpdateMaterialForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCatalogFormValidation;

    /**
     * The material model instance being updated.
     */
    public Material $material;

    /**
     * The material name provided by the user.
     */
    public string $name = '';

    /**
     * Validate the input and persist changes to the material record.
     */
    public function update(): void
    {
        $this->authorizeModuleAction('ubah', 'bahan');

        $this->name = trim($this->name);

        $this->material->update($this->validate());
    }

    /**
     * Get the validation rules for the material update form.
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
