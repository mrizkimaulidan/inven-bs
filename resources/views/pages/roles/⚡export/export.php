<?php

use App\Exports\RolesExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\Role;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the role spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return Role::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('peran', new RolesExport, 'Data Peran');
    }
};
