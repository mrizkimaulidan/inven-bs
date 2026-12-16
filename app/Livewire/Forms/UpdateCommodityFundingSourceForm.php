<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCatalogFormValidation;
use App\Models\CommodityFundingSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Form;

/**
 * Validate funding source fields and update an existing funding source record.
 */
class UpdateCommodityFundingSourceForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCatalogFormValidation;

    /**
     * The commodity funding source model instance being updated.
     */
    public CommodityFundingSource $commodityFundingSource;

    /**
     * The funding source name provided by the user.
     */
    public string $name = '';

    /**
     * Additional details about the funding source.
     */
    public ?string $description = null;

    /**
     * Validate the input and persist changes to the funding source record.
     */
    public function update(): void
    {
        $this->authorizeModuleAction('ubah', 'perolehan');

        $this->name = trim($this->name);
        $this->description = $this->normalizeNullableString($this->description);

        $this->commodityFundingSource->update($this->validate());
    }

    /**
     * Get the validation rules for the funding source update form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->catalogRules(withDescription: true);
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->catalogMessages('perolehan', withDescription: true);
    }
}
