<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCatalogFormValidation;
use App\Models\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Form;

/**
 * Validate brand fields and persist a new brand record.
 */
class StoreBrandForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCatalogFormValidation;

    /**
     * The brand name provided by the user.
     */
    public string $name = '';

    /**
     * Validate the input and persist a new brand record.
     */
    public function store(): void
    {
        $this->authorizeModuleAction('tambah', 'merek');

        $this->name = trim($this->name);

        Brand::query()->create($this->validate());
    }

    /**
     * Get the validation rules for the form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->catalogRules();
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->catalogMessages('merek');
    }
}
