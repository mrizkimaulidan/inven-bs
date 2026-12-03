<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use LogicException;

/**
 * Provide bulk update functionality for a configured column driven by checkbox selection in Livewire components.
 *
 * Requirements & usage:
 * 1. Use this trait alongside `Livewire\WithPagination` and `WithModal`.
 * 2. Define a `#[Computed]` property returning a paginator and expose its name via `bulkPaginatorName()`.
 * 3. Implement `bulkPermissionModule()` and `bulkUpdateRules()`.
 * 4. Optionally override `bulkModelClass()`, `bulkRedirectPath()`, or `bulkRecordLabelColumn()`.
 *
 * Configuration is exposed via methods rather than properties so values are not reset
 * between Livewire requests.
 */
trait WithBulkUpdate
{
    use WithBulkSelection;

    /**
     * Get the validation rules for columns allowed in bulk update operations.
     *
     * @return array<string, mixed>
     */
    protected function bulkUpdateRules(): array
    {
        throw new LogicException('The bulk update rules must be defined by the consuming component.');
    }

    /**
     * Open the shared bulk-update modal after authorizing the action.
     */
    #[On('showBulkUpdateModal')]
    public function showBulkUpdateModal(): void
    {
        $this->authorizeModuleAction('ubah', $this->bulkPermissionModule());

        $this->selected = array_values(array_intersect($this->selected, $this->bulkPageIds()));

        if ($this->selected === []) {
            return;
        }

        $this->showModal('bulk-update');
    }

    /**
     * Confirm and execute bulk update for the given column and value from the modal.
     *
     * @throws ValidationException
     */
    #[On('confirmBulkUpdate')]
    public function confirmBulkUpdate(string $column, mixed $value): void
    {
        $this->authorizeModuleAction('ubah', $this->bulkPermissionModule());

        $this->updateSelectedColumn($column, $value);
    }

    /**
     * Update a whitelisted column for the currently selected records on the active page.
     *
     * @throws ValidationException
     */
    public function updateSelectedColumn(string $column, mixed $value): void
    {
        $this->authorizeModuleAction('ubah', $this->bulkPermissionModule());

        $allowedRules = $this->bulkUpdateRules();

        if (! array_key_exists($column, $allowedRules)) {
            throw new LogicException("Column [{$column}] is not allowed for bulk update.");
        }

        $validated = Validator::make(
            [$column => $value],
            [$column => $allowedRules[$column]],
        )->validate();

        $selectedRecordIds = array_intersect($this->selected, $this->bulkPageIds());

        if ($selectedRecordIds === []) {
            $this->closeModal();

            return;
        }

        $modelClass = $this->bulkModel();

        if (method_exists($modelClass, 'getLoggableAttributes')) {
            $updatedCount = DB::transaction(function () use ($modelClass, $selectedRecordIds, $column, $validated): int {
                $records = $modelClass::query()
                    ->whereIn('id', $selectedRecordIds)
                    ->get();

                foreach ($records as $record) {
                    $record->setAttribute($column, $validated[$column]);
                    $record->save();
                }

                return $records->count();
            });
        } else {
            $updatedCount = $modelClass::query()
                ->whereIn('id', $selectedRecordIds)
                ->update([$column => $validated[$column]]);
        }

        $this->resetSelection();
        $this->closeModal();

        if ($updatedCount > 0) {
            session()->flash('success', "{$updatedCount} data terpilih berhasil diperbarui.");
        }

        if ($updatedCount > 0 && $this->bulkRedirectPath() !== null) {
            $this->redirect($this->bulkRedirectPath(), navigate: true);
        }
    }
}
