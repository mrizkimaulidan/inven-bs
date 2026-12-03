<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use LogicException;
use RuntimeException;

/**
 * Provide shared checkbox selection and paginator synchronization for bulk actions in Livewire components.
 *
 * Requirements & usage:
 * 1. Use this trait alongside `Livewire\WithPagination`.
 * 2. Define a `#[Computed]` property returning a paginator and expose its name via `bulkPaginatorName()`.
 * 3. Implement `bulkPermissionModule()` to define the permission module name.
 * 4. Optionally override `bulkModelClass()`, `bulkRedirectPath()`, or `bulkRecordLabelColumn()`.
 *
 * Configuration is exposed via methods rather than properties so values are not reset
 * between Livewire requests.
 */
trait WithBulkSelection
{
    use AuthorizesModulePermissions;

    /**
     * The IDs of the currently selected records.
     *
     * @var list<string>
     */
    public array $selected = [];

    /**
     * Indicates whether all records on the current page are selected.
     */
    public bool $selectAll = false;

    /**
     * Get the name of the computed property that returns the paginator.
     */
    protected function bulkPaginatorName(): string
    {
        return 'items';
    }

    /**
     * Get the model class used for bulk operations.
     */
    protected function bulkModelClass(): ?string
    {
        return null;
    }

    /**
     * Get the URL to redirect to after a successful bulk operation.
     */
    protected function bulkRedirectPath(): ?string
    {
        return null;
    }

    /**
     * Get the column name used when fetching summary labels for selected records.
     */
    protected function bulkRecordLabelColumn(): string
    {
        return 'name';
    }

    /**
     * Get the permission module name used to authorize bulk actions.
     */
    protected function bulkPermissionModule(): string
    {
        throw new LogicException('The bulk permission module must be defined by the consuming component.');
    }

    /**
     * Get the paginator instance for the current page.
     */
    protected function bulkPaginator(): mixed
    {
        return $this->{$this->bulkPaginatorName()};
    }

    /**
     * Get all record IDs available on the current paginator page.
     *
     * @return list<string>
     */
    protected function bulkPageIds(): array
    {
        return array_map(
            static fn (mixed $recordId): string => (string) $recordId,
            $this->bulkPaginator()->getCollection()->modelKeys(),
        );
    }

    /**
     * Get the selected records from the current page for confirmation display.
     *
     * @return Collection<int, Model>
     */
    #[Computed]
    public function selectedRecords(): Collection
    {
        if ($this->selected === []) {
            return new Collection;
        }

        $selectedRecordIds = array_intersect($this->selected, $this->bulkPageIds());

        if ($selectedRecordIds === []) {
            return new Collection;
        }

        $modelClass = $this->bulkModel();
        $labelColumn = $this->bulkRecordLabelColumn();

        return $modelClass::query()
            ->whereIn('id', $selectedRecordIds)
            ->get(['id', $labelColumn]);
    }

    /**
     * Resolve the Eloquent model class used for bulk operations.
     *
     * @return class-string<Model>
     */
    protected function bulkModel(): string
    {
        $configuredModel = $this->bulkModelClass();

        if ($configuredModel !== null) {
            /** @var class-string<Model> $configuredModel */
            return $configuredModel;
        }

        $firstModel = $this->bulkPaginator()->getCollection()->first();

        if (! $firstModel instanceof Model) {
            throw new RuntimeException('Unable to resolve bulk model: the current page is empty.');
        }

        return $firstModel::class;
    }

    /**
     * Handle toggling the "select all" checkbox for the current page.
     */
    public function updatedSelectAll(bool $value): void
    {
        $this->selected = $value ? $this->bulkPageIds() : [];
    }

    /**
     * Synchronize the "select all" state when individual checkboxes change.
     */
    public function updatedSelected(): void
    {
        $pageIds = $this->bulkPageIds();
        $selectedOnPage = array_intersect($pageIds, $this->selected);

        $this->selectAll = $pageIds !== []
            && count($selectedOnPage) === count($pageIds);
    }

    /**
     * Reset selection whenever any paginator page changes.
     */
    public function updatingPaginators(mixed $page, string $pageName): void
    {
        $this->resetSelection();
    }

    /**
     * Clear the current record selection and "select all" flag.
     */
    public function resetSelection(): void
    {
        $this->selected = [];
        $this->selectAll = false;
    }
}
