<?php

namespace App\Livewire\Forms;

use App\Enums\CommodityCondition;
use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCommodityFormValidation;
use App\Models\Commodity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;
use RuntimeException;
use Throwable;

/**
 * Validate commodity changes and replace the image when a new one is provided.
 */
class UpdateCommodityForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCommodityFormValidation;

    /**
     * The commodity model instance being updated.
     */
    public ?Commodity $commodity = null;

    /**
     * The replacement image uploaded for the commodity.
     */
    public ?TemporaryUploadedFile $image = null;

    /**
     * The selected location ID.
     */
    public int $commodity_location_id = 0;

    /**
     * The selected funding source ID.
     */
    public int $commodity_funding_source_id = 0;

    /**
     * The selected brand ID.
     */
    public int $brand_id = 0;

    /**
     * The selected material ID.
     */
    public int $material_id = 0;

    /**
     * The commodity name provided by the user.
     */
    public string $name = '';

    /**
     * The unique code assigned to the commodity.
     */
    public string $item_code = '';

    /**
     * The QR code value assigned to the commodity.
     */
    public ?string $qr_code = null;

    /**
     * The year the commodity was purchased.
     */
    public int $purchase_year = 0;

    /**
     * The current condition of the commodity.
     */
    public ?CommodityCondition $condition = null;

    /**
     * The number of commodity units.
     */
    public ?int $quantity = 0;

    /**
     * The price of one commodity unit.
     */
    public ?int $unit_price = 0;

    /**
     * Additional notes about the commodity.
     */
    public ?string $notes = null;

    /**
     * Fill the form fields from a persisted commodity record.
     */
    public function fillFromModel(Commodity $commodity): void
    {
        $this->commodity = $commodity;
        $this->image = null;

        $this->fill([
            'commodity_funding_source_id' => $commodity->commodity_funding_source_id,
            'commodity_location_id' => $commodity->commodity_location_id,
            'brand_id' => $commodity->brand_id,
            'material_id' => $commodity->material_id,
            'item_code' => $commodity->item_code,
            'qr_code' => $commodity->qr_code,
            'name' => $commodity->name,
            'purchase_year' => $commodity->purchase_year,
            'condition' => $commodity->condition,
            'quantity' => $commodity->quantity,
            'unit_price' => $commodity->unit_price,
            'notes' => $commodity->notes,
        ]);
    }

    /**
     * Validate the input and persist changes to the commodity record.
     */
    public function update(): void
    {
        $this->authorizeModuleAction('ubah', 'barang');

        if (! $this->commodity instanceof Commodity) {
            throw new RuntimeException('Commodity model must be loaded before updating.');
        }

        $commodity = $this->commodity;
        $validated = collect($this->validate())->except('image');

        $quantity = $this->quantity ?? 0;
        $unitPrice = $this->unit_price ?? 0;
        $actorId = auth()->id() ?? throw new RuntimeException('Authenticated user is not available.');
        $oldImage = $commodity->image;
        $hasNewImage = $this->image instanceof TemporaryUploadedFile;

        $validated->put('quantity', $quantity);
        $validated->put('unit_price', $unitPrice);
        $validated->put('updated_by', $actorId);
        $newImagePath = null;

        if ($hasNewImage) {
            $newImagePath = $this->image->store('barang', 'public');

            if (! is_string($newImagePath)) {
                throw new RuntimeException('Commodity image could not be stored.');
            }

            $validated->put('image', $newImagePath);
        }

        try {
            DB::transaction(static function () use ($commodity, $validated): void {
                $commodity->fill($validated->toArray());
                $commodity->recalculateTotalPrice();
                $commodity->save();
            });
        } catch (Throwable $exception) {
            $this->deletePublicFileIfExists(
                $newImagePath,
                'Replacement commodity image could not be removed after a failed write.',
            );

            throw $exception;
        }

        if ($hasNewImage) {
            $this->deletePublicFileIfExists(
                $oldImage,
                'Previous commodity image could not be removed after replacement.',
            );
        }
    }

    /**
     * Get the validation rules for the commodity update form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->commodityRules(
            ignoreId: $this->commodity?->id,
            requireImage: false,
        );
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->commodityMessages();
    }

    /**
     * Get the custom validation attribute names in Indonesian.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return $this->commodityValidationAttributes();
    }
}
