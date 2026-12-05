<?php

use App\Enums\CommodityCondition;
use App\Livewire\Concerns\WithBulkDelete;
use App\Livewire\Concerns\WithFilters;
use App\Livewire\Concerns\WithModal;
use App\Models\Brand;
use App\Models\Commodity;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Filter and paginate inventory, manage modal state, and handle commodity actions.
 */
new #[Title('Halaman Daftar Barang')] class extends Component
{
    use WithBulkDelete, WithFilters, WithModal, WithPagination;

    /**
     * The number of items to display per page.
     */
    #[Url(as: 'per_page')]
    public int $perPage = 5;

    /**
     * The search query string.
     */
    #[Url]
    public string $search = '';

    /**
     * Initialize the default inventory filters.
     */
    public function mount(): void
    {
        $this->initializeFilters([
            'category' => '',
            'condition' => '',
            'purchase_year' => '',
            'funding_source' => '',
            'material' => '',
            'brand' => '',
            'location' => '',
            'created_by' => '',
            'price_min' => '',
            'price_max' => '',
            'quantity_min' => '',
            'quantity_max' => '',
        ]);
    }

    /**
     * Get a listing of the commodity funding sources.
     *
     * @return Collection<int, CommodityFundingSource>
     */
    #[Computed]
    public function commodityFundingSources(): Collection
    {
        return CommodityFundingSource::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the materials.
     *
     * @return Collection<int, Material>
     */
    #[Computed]
    public function materials(): Collection
    {
        return Material::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the brands.
     *
     * @return Collection<int, Brand>
     */
    #[Computed]
    public function brands(): Collection
    {
        return Brand::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the commodity locations.
     *
     * @return Collection<int, CommodityLocation>
     */
    #[Computed]
    public function commodityLocations(): Collection
    {
        return CommodityLocation::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the unique commodity purchase years.
     *
     * @return array<int, mixed>
     */
    #[Computed]
    public function purchaseYears(): array
    {
        return Commodity::query()
            ->distinct()
            ->orderByDesc('purchase_year')
            ->pluck('purchase_year')
            ->all();
    }

    /**
     * Get a listing of the users.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function createdBy(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the commodity condition options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function conditions(): array
    {
        return CommodityCondition::options();
    }

    /**
     * Map each filter key to its corresponding column, scope, or resolver.
     *
     * @return array<string, mixed>
     */
    protected function filterMap(): array
    {
        return [
            'condition' => ['scope' => 'whereCondition', 'cast' => 'int'],
            'purchase_year' => ['scope' => 'wherePurchaseYear', 'cast' => 'int'],
            'funding_source' => ['column' => 'commodity_funding_source_id', 'cast' => 'int'],
            'material' => ['column' => 'material_id', 'cast' => 'int'],
            'brand' => ['column' => 'brand_id', 'cast' => 'int'],
            'location' => ['column' => 'commodity_location_id', 'cast' => 'int'],
            'created_by' => ['column' => 'created_by', 'cast' => 'int'],
            'price_min' => static fn (Builder $query, mixed $filterValue): Builder => $query->where('unit_price', '>=', (int) $filterValue),
            'price_max' => static fn (Builder $query, mixed $filterValue): Builder => $query->where('unit_price', '<=', (int) $filterValue),
            'quantity_min' => static fn (Builder $query, mixed $filterValue): Builder => $query->where('quantity', '>=', (int) $filterValue),
            'quantity_max' => static fn (Builder $query, mixed $filterValue): Builder => $query->where('quantity', '<=', (int) $filterValue),
        ];
    }

    /**
     * Get a listing of the commodities with pagination.
     *
     * @return LengthAwarePaginator<int, Commodity>
     */
    #[Computed]
    public function commodities(): LengthAwarePaginator
    {
        $perPage = max(1, $this->perPage);
        $keyword = trim($this->search);

        $query = Commodity::query()
            ->select([
                'id',
                'commodity_funding_source_id',
                'commodity_location_id',
                'brand_id',
                'material_id',
                'item_code',
                'name',
                'image',
                'purchase_year',
                'condition',
                'quantity',
                'total_price',
                'unit_price',
                'qr_code',
            ])
            ->with([
                'commodityFundingSource:id,name',
                'commodityLocation:id,name',
                'brand:id,name',
                'material:id,name',
            ]);

        $query->when($keyword !== '', static function (Builder $query) use ($keyword): void {
            $query->search($keyword);
        });

        $this->applyFilters($query, $this->filterMap());

        return $query->paginate($perPage);
    }

    /**
     * Get the condition-based summary counts.
     *
     * @return array{total: int, good: int, poor: int, heavily_damaged: int}
     */
    #[Computed]
    public function conditionCounts(): array
    {
        $counts = Commodity::query()
            ->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN `condition` = ? THEN 1 END) AS good', [CommodityCondition::GOOD->value])
            ->selectRaw('COUNT(CASE WHEN `condition` = ? THEN 1 END) AS poor', [CommodityCondition::POOR->value])
            ->selectRaw('COUNT(CASE WHEN `condition` = ? THEN 1 END) AS heavily_damaged', [CommodityCondition::HEAVILY_DAMAGED->value])
            ->first();

        return [
            'total' => (int) $counts->total,
            'good' => (int) $counts->good,
            'poor' => (int) $counts->poor,
            'heavily_damaged' => (int) $counts->heavily_damaged,
        ];
    }

    /**
     * Resolve the icon and badge styling for a condition.
     *
     * @return array{icon: string, badge: string}
     */
    public function conditionStyle(CommodityCondition $condition): array
    {
        return $condition->style();
    }

    /**
     * Generate a new QR code for the commodity.
     */
    public function generateQrCode(Commodity $commodity): void
    {
        $this->authorizeModuleAction('ubah', 'barang');

        $commodity->update([
            'qr_code' => (string) Str::ulid(),
        ]);

        session()->flash('success', 'Kode QR barang berhasil dibuat.');
    }

    /**
     * The name of the computed property used by bulk traits.
     */
    protected function bulkPaginatorName(): string
    {
        return 'commodities';
    }

    /**
     * Get the model class used by bulk traits.
     *
     * @return class-string<Commodity>
     */
    protected function bulkModelClass(): string
    {
        return Commodity::class;
    }

    /**
     * Get the destination after a successful bulk operation.
     */
    protected function bulkRedirectPath(): ?string
    {
        return route('barang.index');
    }

    /**
     * Get the permission module name used by bulk actions.
     */
    protected function bulkPermissionModule(): string
    {
        return 'barang';
    }

    protected function modalPermissionModule(): string
    {
        return $this->bulkPermissionModule();
    }

    /**
     * Open the commodity bulk-update modal for records on the current page.
     */
    #[On('showBulkUpdateModal')]
    public function showBulkUpdateModal(): void
    {
        $this->authorizeModuleAction('ubah', 'barang');
        $this->selected = array_values(array_intersect($this->selected, $this->bulkPageIds()));

        if ($this->selected === []) {
            return;
        }

        $this->showModal('bulk-update');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Commodity $commodity): void
    {
        $this->authorizeModuleAction('hapus', 'barang');

        $commodity->delete();

        session()->flash('success', 'Data barang berhasil dihapus!');
    }

    /**
     * Reset pagination and selection state when filter or page-size properties change.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }

        if ($property === 'search') {
            $this->resetSelection();
        }
    }
};
