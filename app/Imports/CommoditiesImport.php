<?php

namespace App\Imports;

use App\Enums\CommodityCondition;
use App\Models\Brand;
use App\Models\Commodity;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use RuntimeException;

/**
 * Create commodity records by resolving spreadsheet references by name.
 */
class CommoditiesImport implements SkipsEmptyRows, ToModel, WithHeadingRow
{
    /**
     * Cache resolved reference IDs for repeated spreadsheet values.
     *
     * @var array<string, int>
     */
    private array $referenceIds = [];

    /**
     * Build a commodity model instance from an imported spreadsheet row.
     *
     * @param  array<string, mixed>  $spreadsheetRow
     */
    public function model(array $spreadsheetRow): ?Commodity
    {
        $conditionLabel = trim((string) ($spreadsheetRow['kondisi'] ?? ''));
        $condition = CommodityCondition::fromLabel($conditionLabel);

        if ($condition === null) {
            throw new InvalidArgumentException("Nilai kondisi '{$conditionLabel}' tidak valid.");
        }

        $itemCode = trim((string) ($spreadsheetRow['kode_barang'] ?? ''));
        $name = trim((string) ($spreadsheetRow['nama_barang'] ?? ''));

        if ($itemCode === '') {
            throw new InvalidArgumentException('Kolom Kode Barang wajib diisi.');
        }

        if ($name === '') {
            throw new InvalidArgumentException('Kolom Nama Barang wajib diisi.');
        }

        $quantity = max(0, (int) ($spreadsheetRow['jumlah'] ?? 0));
        $unitPrice = max(0, (int) ($spreadsheetRow['harga_satuan'] ?? 0));
        $purchaseYear = (int) ($spreadsheetRow['tahun_pembelian'] ?? $spreadsheetRow['tahun_perolehan'] ?? now()->year);
        $notes = isset($spreadsheetRow['catatan']) ? trim((string) $spreadsheetRow['catatan']) : '';
        $actorId = auth()->id() ?? throw new RuntimeException('Authenticated user is not available.');

        $commodity = new Commodity([
            'commodity_funding_source_id' => $this->resolveReferenceId(
                CommodityFundingSource::query(),
                (string) ($spreadsheetRow['sumber_perolehan'] ?? ''),
                'Sumber Perolehan',
            ),
            'commodity_location_id' => $this->resolveReferenceId(
                CommodityLocation::query(),
                (string) ($spreadsheetRow['ruangan'] ?? ''),
                'Ruangan',
            ),
            'created_by' => $actorId,
            'updated_by' => $actorId,
            'brand_id' => $this->resolveReferenceId(
                Brand::query(),
                (string) ($spreadsheetRow['merek'] ?? ''),
                'Merek',
            ),
            'material_id' => $this->resolveReferenceId(
                Material::query(),
                (string) ($spreadsheetRow['bahan'] ?? ''),
                'Bahan',
            ),
            'item_code' => $itemCode,
            'qr_code' => (string) Str::ulid(),
            'name' => $name,
            'purchase_year' => $purchaseYear,
            'condition' => $condition,
            'image' => 'img/example-image.jpg',
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'notes' => $notes !== '' ? $notes : null,
        ]);

        $commodity->recalculateTotalPrice();

        return $commodity;
    }

    /**
     * Resolve a spreadsheet reference by its displayed name.
     *
     * @param  Builder<Model>  $query
     */
    private function resolveReferenceId(Builder $query, string $value, string $label): int
    {
        $name = trim($value);

        if ($name === '') {
            throw new InvalidArgumentException("Kolom {$label} wajib diisi.");
        }

        $modelClass = $query->getModel()::class;
        $cacheKey = $modelClass.':'.mb_strtolower($name);

        if (! array_key_exists($cacheKey, $this->referenceIds)) {
            $id = $query
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->value('id');

            if ($id === null) {
                throw new InvalidArgumentException("{$label} '{$name}' tidak ditemukan.");
            }

            $this->referenceIds[$cacheKey] = (int) $id;
        }

        return $this->referenceIds[$cacheKey];
    }
}
