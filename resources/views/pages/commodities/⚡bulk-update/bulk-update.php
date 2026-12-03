<?php

use App\Enums\CommodityCondition;
use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Models\Brand;
use App\Models\Commodity;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Render and submit the bulk-update modal for selected commodities.
 */
new class extends Component
{
    use AuthorizesModulePermissions;

    /**
     * Selected commodity names to display in the confirmation modal.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $records = [];

    /**
     * IDs of the commodities selected on the listing page.
     *
     * @var list<string>
     */
    #[Locked]
    public array $commodityIds = [];

    /**
     * Candidate values for fields supported by bulk update.
     *
     * @var array<string, mixed>
     */
    public array $updates = [
        'commodity_location_id' => '',
        'commodity_funding_source_id' => '',
        'brand_id' => '',
        'material_id' => '',
        'purchase_year' => '',
        'condition' => '',
        'quantity' => '',
        'unit_price' => '',
        'notes' => '',
    ];

    /**
     * Initialize the commodity bulk-update modal.
     *
     * @param  array<int, mixed>  $records
     * @param  array<int, mixed>  $commodityIds
     */
    public function mount(array $records = [], array $commodityIds = []): void
    {
        $this->records = array_values(array_map(
            static fn (mixed $record): string => (string) $record,
            $records,
        ));
        $this->commodityIds = array_values(array_unique(array_map(
            static fn (mixed $commodityId): string => (string) $commodityId,
            $commodityIds,
        )));
    }

    /**
     * Get available commodity locations for the bulk update field.
     *
     * @return Collection<int, CommodityLocation>
     */
    #[Computed]
    public function locations(): Collection
    {
        return CommodityLocation::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get available commodity funding sources.
     *
     * @return Collection<int, CommodityFundingSource>
     */
    #[Computed]
    public function commodityFundingSources(): Collection
    {
        return CommodityFundingSource::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get available brands.
     *
     * @return Collection<int, Brand>
     */
    #[Computed]
    public function brands(): Collection
    {
        return Brand::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get available materials.
     *
     * @return Collection<int, Material>
     */
    #[Computed]
    public function materials(): Collection
    {
        return Material::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get available commodity condition options.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function conditions(): array
    {
        return CommodityCondition::options();
    }

    /**
     * Get validation rules for the editable commodity fields.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function bulkUpdateRules(): array
    {
        return [
            'commodity_location_id' => ['required', 'integer', 'exists:commodity_locations,id'],
            'commodity_funding_source_id' => ['required', 'integer', 'exists:commodity_funding_sources,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'purchase_year' => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'condition' => ['required', Rule::enum(CommodityCondition::class)],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'notes' => ['present', 'nullable', 'string'],
        ];
    }

    /**
     * Validate and persist selected fields for all selected commodities.
     *
     * @throws ValidationException
     */
    public function submit(): void
    {
        $this->authorizeModuleAction('ubah', 'barang');
        $allowedRules = $this->bulkUpdateRules();
        $rules = [];
        $fieldsToUpdate = [];

        foreach ($allowedRules as $field => $fieldRules) {
            if (filled($this->updates[$field] ?? null)) {
                $rules["updates.{$field}"] = $fieldRules;
                $fieldsToUpdate[] = $field;
            }
        }

        if ($fieldsToUpdate === []) {
            throw ValidationException::withMessages([
                'updates' => 'Isi setidaknya satu kolom untuk diperbarui.',
            ]);
        }

        $validated = $this->validate($rules);
        $updates = [];

        foreach ($fieldsToUpdate as $field) {
            $updates[$field] = $validated['updates'][$field];
        }

        $commodityIds = array_map('intval', $this->commodityIds);
        $updatedCount = DB::transaction(function () use ($commodityIds, $updates): int {
            $records = Commodity::query()->whereIn('id', $commodityIds)->get();

            if ($records->isEmpty()) {
                throw ValidationException::withMessages([
                    'updates' => 'Barang yang dipilih sudah tidak tersedia.',
                ]);
            }

            $actorId = auth()->id();

            if ($actorId === null) {
                throw new AuthorizationException;
            }

            $updatedCount = 0;

            foreach ($records as $record) {
                $recordUpdates = $updates;

                if (array_key_exists('quantity', $recordUpdates) || array_key_exists('unit_price', $recordUpdates)) {
                    $quantity = (int) ($recordUpdates['quantity'] ?? $record->quantity);
                    $unitPrice = (int) ($recordUpdates['unit_price'] ?? $record->unit_price);

                    $recordUpdates['total_price'] = $quantity * $unitPrice;
                }

                $recordUpdates['updated_by'] = $actorId;
                $record->fill($recordUpdates);

                if ($record->isDirty()) {
                    $record->save();
                    $updatedCount++;
                }
            }

            return $updatedCount;
        });

        if ($updatedCount > 0) {
            session()->flash('success', "{$updatedCount} data terpilih berhasil diperbarui.");
        } else {
            session()->flash('info', 'Tidak ada perubahan pada data terpilih.');
        }

        $this->redirect(route('barang.index'), navigate: true);
    }
};
