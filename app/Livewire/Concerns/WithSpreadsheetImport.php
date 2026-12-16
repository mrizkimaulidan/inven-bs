<?php

namespace App\Livewire\Concerns;

use App\Livewire\Forms\ImportForm;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Provide shared spreadsheet validation, error handling, and redirect flow for import modals.
 */
trait WithSpreadsheetImport
{
    use AuthorizesModulePermissions;
    use WithFileUploads;

    /**
     * The import form state.
     */
    public ImportForm $importForm;

    /**
     * Execute a spreadsheet import with authorization and user-friendly error reporting.
     */
    protected function handleImport(
        string $module,
        object $importer,
        string $successMessage,
        string $redirectRoute,
    ): void {
        $this->authorizeModuleAction('impor', $module);

        $this->importForm->validate();

        try {
            Excel::import($importer, $this->importForm->spreadsheetFile);
        } catch (InvalidArgumentException $exception) {
            $this->addError('importForm.spreadsheetFile', $exception->getMessage());

            return;
        } catch (QueryException $exception) {
            report($exception);
            $this->addError('importForm.spreadsheetFile', 'Data pada file spreadsheet gagal disimpan. Periksa duplikasi atau format data.');

            return;
        }

        session()->flash('success', $successMessage);

        $this->redirect(route($redirectRoute), navigate: true);
    }
}
