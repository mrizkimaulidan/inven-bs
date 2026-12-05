<?php

namespace App\Livewire\Concerns;

use App\Services\BulkDeleteService;
use Livewire\Attributes\On;

/**
 * Provide bulk delete functionality driven by checkbox selection in Livewire components.
 *
 * Requirements & usage:
 * 1. Use this trait alongside `Livewire\WithPagination` and `WithModal`.
 * 2. Define a `#[Computed]` property returning a paginator and expose its name via `bulkPaginatorName()`.
 * 3. Implement `bulkPermissionModule()` to define the permission module name.
 * 4. Optionally override `bulkModelClass()`, `bulkRedirectPath()`, or `bulkRecordLabelColumn()`.
 *
 * Configuration is exposed via methods rather than properties so values are not reset
 * between Livewire requests.
 */
trait WithBulkDelete
{
    use WithBulkSelection;

    /**
     * Open the shared bulk-delete confirmation modal after authorizing the action.
     */
    #[On('showBulkDeleteConfirmationModal')]
    public function showBulkDeleteConfirmation(): void
    {
        $this->authorizeModuleAction('hapus', $this->bulkPermissionModule());

        $this->selected = array_values(array_intersect($this->selected, $this->bulkPageIds()));

        if ($this->selected === []) {
            return;
        }

        $this->showModal('bulk-destroy');
    }

    /**
     * Confirm and execute bulk deletion from the confirmation modal.
     */
    #[On('confirmBulkDelete')]
    public function confirmBulkDelete(BulkDeleteService $bulkDeleteService): void
    {
        $this->authorizeModuleAction('hapus', $this->bulkPermissionModule());

        $selectedRecordIds = array_values(array_intersect($this->selected, $this->bulkPageIds()));
        $deletedCount = $selectedRecordIds === []
            ? 0
            : $bulkDeleteService->delete($this->bulkModel(), $selectedRecordIds);

        $this->resetSelection();
        $this->closeModal();

        if ($deletedCount > 0) {
            session()->flash('success', "{$deletedCount} data terpilih berhasil dihapus.");
        }

        if ($deletedCount > 0 && $this->bulkRedirectPath() !== null) {
            $this->redirect($this->bulkRedirectPath(), navigate: true);
        }
    }
}
