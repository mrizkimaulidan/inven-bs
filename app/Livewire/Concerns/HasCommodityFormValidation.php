<?php

namespace App\Livewire\Concerns;

use App\Enums\CommodityCondition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Provide shared validation rules, messages, and image cleanup helpers for commodity forms.
 */
trait HasCommodityFormValidation
{
    /**
     * Get the shared validation rules for commodity create and update forms.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function commodityRules(?int $ignoreId = null, bool $requireImage = true): array
    {
        $itemCodeUnique = $ignoreId !== null
            ? Rule::unique('commodities', 'item_code')->ignore($ignoreId)
            : 'unique:commodities,item_code';

        $rules = [
            'commodity_location_id' => ['required', 'integer', 'exists:commodity_locations,id'],
            'commodity_funding_source_id' => ['required', 'integer', 'exists:commodity_funding_sources,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'name' => ['required', 'string', 'max:255'],
            'item_code' => ['required', 'string', 'max:255', $itemCodeUnique],
            'purchase_year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'condition' => ['required', Rule::enum(CommodityCondition::class)],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'image' => [
                $requireImage ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];

        if ($ignoreId !== null) {
            $rules['qr_code'] = ['nullable', 'string', 'max:255', Rule::unique('commodities', 'qr_code')->ignore($ignoreId)];
        }

        return $rules;
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function commodityMessages(): array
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

            'image.required' => 'Gambar barang wajib diunggah.',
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
    protected function commodityValidationAttributes(): array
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

    /**
     * Remove a stored commodity image on the public disk if it is not the shared placeholder.
     */
    protected function deletePublicFileIfExists(?string $path, string $failureMessage): void
    {
        if (! is_string($path) || $path === '' || $path === 'img/example-image.jpg') {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            report(new RuntimeException($failureMessage));
        }
    }
}
