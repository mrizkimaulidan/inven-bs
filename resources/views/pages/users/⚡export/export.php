<?php

use App\Exports\UsersExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the user spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return User::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('pengguna', new UsersExport, 'Data Pengguna');
    }
};
