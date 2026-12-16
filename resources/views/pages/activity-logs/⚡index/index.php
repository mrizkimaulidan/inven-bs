<?php

use App\Livewire\Concerns\WithBulkDelete;
use App\Livewire\Concerns\WithFilters;
use App\Livewire\Concerns\WithModal;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Halaman Daftar Log Aktivitas')] class extends Component
{
    use WithBulkDelete, WithFilters, WithModal, WithPagination;

    /**
     * The number of items to display per page.
     */
    #[Url(as: 'per_page')]
    public int $perPage = 10;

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
            'causer' => '',
            'ip_address' => '',
            'start_date' => '',
            'end_date' => '',
        ]);
    }

    /**
     * Get users ordered alphabetically for filter options.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::select('id', 'name')->orderBy('name')->get();
    }

    /**
     * Get distinct non-null IP addresses from audit logs for filter options.
     *
     * @return SupportCollection<int, string>
     */
    #[Computed]
    public function ipAddresses(): SupportCollection
    {
        return AuditLog::query()
            ->whereNotNull('ip_address')
            ->distinct()
            ->orderBy('ip_address')
            ->pluck('ip_address');
    }

    /**
     * Get a listing of the resource with pagination.
     *
     * @return LengthAwarePaginator<int, AuditLog>
     */
    #[Computed]
    public function activityLogs(): LengthAwarePaginator
    {
        $perPage = max(1, $this->perPage);
        $keyword = trim($this->search);

        $query = AuditLog::query()
            ->select(['id', 'event', 'description', 'causer_id', 'causer_type', 'ip_address', 'created_at'])
            ->with('causer:id,name,email')
            ->when(filled($keyword), static function (Builder $query) use ($keyword): void {
                $query->search($keyword);
            })
            ->latest();

        $this->applyFilters($query, $this->filterMap());

        return $query->paginate($perPage);
    }

    /**
     * The name of the computed property used by WithBulkDelete.
     */
    protected function bulkPaginatorName(): string
    {
        return 'activityLogs';
    }

    /**
     * Get the permission module name used by bulk delete actions.
     */
    protected function bulkPermissionModule(): string
    {
        return 'log aktivitas';
    }

    protected function modalPermissionModule(): string
    {
        return $this->bulkPermissionModule();
    }

    /**
     * Map each filter key to its corresponding column, scope, or resolver.
     *
     * @return array<string, mixed>
     */
    public function filterMap(): array
    {
        $now = now();

        return [
            'causer' => ['column' => 'causer_id', 'cast' => 'int'],
            'ip_address' => ['column' => 'ip_address', 'cast' => 'string'],
            'start_date' => static fn (Builder $query, mixed $filterValue): Builder => $query->where(
                'created_at',
                '>=',
                $now->parse((string) $filterValue)->startOfDay()
            ),
            'end_date' => static fn (Builder $query, mixed $filterValue): Builder => $query->where(
                'created_at',
                '<=',
                $now->parse((string) $filterValue)->endOfDay()
            ),
        ];
    }

    /**
     * Reset pagination when filter or page-size properties change.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }

        if ($property === 'search' || str_starts_with($property, 'filters.')) {
            $this->resetSelection();
        }
    }
};
