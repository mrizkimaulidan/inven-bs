<?php

namespace App\Livewire\Concerns;

use App\Livewire\Forms\ExportForm;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Provide shared export validation and download handling for export modals.
 */
trait WithSpreadsheetExport
{
    use AuthorizesModulePermissions;

    /**
     * The export form state.
     */
    public ExportForm $form;

    /**
     * Authorize, validate, and download the requested export file.
     */
    protected function handleExport(string $module, object $exporter, string $filenamePrefix): BinaryFileResponse
    {
        $this->authorizeModuleAction('ekspor', $module);

        $this->form->validate();

        return $exporter->download(
            $this->form->filename($filenamePrefix),
            $this->form->formatEnum()->writerType(),
        );
    }
}
