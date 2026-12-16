<?php

use App\Imports\MaterialsImport;
use App\Livewire\Concerns\WithSpreadsheetImport;
use Livewire\Component;

/**
 * Validate the uploaded spreadsheet, import material rows, and redirect after success.
 */
new class extends Component
{
    use WithSpreadsheetImport;

    /**
     * Import the uploaded spreadsheet and redirect to the listing.
     */
    public function import(): void
    {
        $this->handleImport('bahan', new MaterialsImport, 'Data bahan berhasil diimpor!', 'bahan.index');
    }
};
