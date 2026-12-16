<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasCommodityFormValidation;
use App\Models\Commodity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;
use RuntimeException;
use Throwable;

/**
 * Validate commodity details, store its image, and create an inventory record.
 */
class StoreCommodityForm extends Form
{
    use AuthorizesModulePermissions;
    use HasCommodityFormValidation;

    /**
     * The image uploaded for the commodity.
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
     * The current condition value of the commodity.
     */
    public int $condition = 0;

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
     * Validate the input and persist a new commodity record.
     */
    public function store(): void
    {
        $this->authorizeModuleAction('tambah', 'barang');

        $validated = $this->validate();

        if (! $this->image instanceof TemporaryUploadedFile) {
            throw new RuntimeException('Commodity image is missing after validation.');
        }

        $quantity = (int) ($this->quantity ?? 0);
        $unitPrice = (int) ($this->unit_price ?? 0);
        $actorId = auth()->id() ?? throw new RuntimeException('Authenticated user is not available.');

        $validated['qr_code'] = (string) Str::ulid();
        $validated['quantity'] = $quantity;
        $validated['unit_price'] = $unitPrice;
        $validated['created_by'] = $actorId;
        $validated['updated_by'] = $actorId;
        $imagePath = $this->image->store('barang', 'public');

        if (! is_string($imagePath)) {
            throw new RuntimeException('Commodity image could not be stored.');
        }

        $validated['image'] = $imagePath;
        $commodity = new Commodity($validated);
        $commodity->recalculateTotalPrice();

        try {
            DB::transaction(static function () use ($commodity): void {
                $commodity->save();
            });
        } catch (Throwable $exception) {
            $this->deletePublicFileIfExists(
                $imagePath,
                'Stored commodity image could not be removed after a failed write.',
            );

            throw $exception;
        }
    }

    /**
     * Get the validation rules for the commodity form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->commodityRules();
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
