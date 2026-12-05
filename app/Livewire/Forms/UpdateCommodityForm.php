<?php

namespace App\Livewire\Forms;

use App\Enums\CommodityCondition;
use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Models\Commodity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
            if (is_string($newImagePath)) {
                $disk = Storage::disk('public');

                if ($disk->exists($newImagePath) && ! $disk->delete($newImagePath)) {
                    report(new RuntimeException('Replacement commodity image could not be removed after a failed write.'));
                }
            }

            throw $exception;
        }

        if ($hasNewImage && is_string($oldImage) && $oldImage !== '' && Storage::disk('public')->exists($oldImage)) {
            if (! Storage::disk('public')->delete($oldImage)) {
                report(new RuntimeException('Previous commodity image could not be removed after replacement.'));
            }
        }
    }

    /**
     * Get the validation rules for the commodity update form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        $ignoreId = $this->commodity?->id;

        return [
            'commodity_location_id' => ['required', 'integer', 'exists:commodity_locations,id'],
            'commodity_funding_source_id' => ['required', 'integer', 'exists:commodity_funding_sources,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'name' => ['required', 'string', 'max:255'],
            'item_code' => ['required', 'string', 'max:255', Rule::unique('commodities', 'item_code')->ignore($ignoreId)],
            'qr_code' => ['nullable', 'string', 'max:255', Rule::unique('commodities', 'qr_code')->ignore($ignoreId)],
            'purchase_year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'condition' => [
                'required',
                Rule::enum(CommodityCondition::class),
            ],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'commodity_location_id.required' => 'Ruangan barang wajib dipilih.',
            'commodity_location_id.integer' => 'Ruangan yang dipilih tidak valid.',
            'commodity_location_id.exists' => 'Ruangan yang dipilih tidak valid.',

            'commodity_funding_source_id.required' => 'Perolehan barang wajib dipilih.',
            'commodity_funding_source_id.integer' => 'Perolehan yang dipilih tidak valid.',
            'commodity_funding_source_id.exists' => 'Perolehan yang dipilih tidak valid.',

            'brand_id.required' => 'Merek wajib dipilih.',
            'brand_id.integer' => 'Merek yang dipilih tidak valid.',
            'brand_id.exists' => 'Merek yang dipilih tidak valid.',

            'material_id.required' => 'Bahan wajib dipilih.',
            'material_id.integer' => 'Bahan yang dipilih tidak valid.',
            'material_id.exists' => 'Bahan yang dipilih tidak valid.',

            'name.required' => 'Nama barang wajib diisi.',
            'name.string' => 'Nama barang harus berupa teks.',
            'name.max' => 'Nama barang maksimal 255 karakter.',

            'item_code.required' => 'Kode barang wajib diisi.',
            'item_code.string' => 'Kode barang harus berupa teks.',
            'item_code.max' => 'Kode barang maksimal 255 karakter.',
            'item_code.unique' => 'Kode barang sudah digunakan.',

            'qr_code.string' => 'Kode QR harus berupa teks.',
            'qr_code.max' => 'Kode QR maksimal 255 karakter.',
            'qr_code.unique' => 'Kode QR sudah digunakan.',

            'purchase_year.required' => 'Tahun pembelian wajib diisi.',
            'purchase_year.integer' => 'Tahun pembelian harus berupa angka.',
            'purchase_year.min' => 'Tahun pembelian minimal 1900.',
            'purchase_year.max' => 'Tahun pembelian tidak boleh melebihi tahun sekarang.',

            'condition.required' => 'Kondisi barang wajib dipilih.',
            'condition.enum' => 'Kondisi barang tidak valid.',

            'quantity.integer' => 'Jumlah harus berupa angka.',
            'quantity.min' => 'Jumlah tidak boleh negatif.',

            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',

            'unit_price.integer' => 'Harga satuan harus berupa angka.',
            'unit_price.min' => 'Harga satuan tidak boleh negatif.',

            'notes.string' => 'Catatan harus berupa teks.',
        ];
    }

    /**
     * Get the custom validation attribute names in Indonesian.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'commodity_location_id' => 'ruangan barang',
            'commodity_funding_source_id' => 'perolehan barang',
            'brand_id' => 'merek',
            'material_id' => 'bahan',
            'name' => 'nama barang',
            'item_code' => 'kode barang',
            'qr_code' => 'kode QR',
            'purchase_year' => 'tahun pembelian',
            'condition' => 'kondisi barang',
            'quantity' => 'jumlah',
            'image' => 'gambar',
            'unit_price' => 'harga satuan',
            'notes' => 'catatan',
        ];
    }
}
