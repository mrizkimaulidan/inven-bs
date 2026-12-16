<?php

use App\Imports\CommoditiesImport;
use App\Livewire\Concerns\WithSpreadsheetImport;
use Livewire\Component;

/**
 * Validate the uploaded spreadsheet, import commodity rows, and redirect after success.
 */
new class extends Component
{
    use WithSpreadsheetImport;

    /**
     * Import the uploaded spreadsheet and redirect to the listing.
     */
    public function import(): void
    {
        $this->handleImport('barang', new CommoditiesImport, 'Data barang berhasil diimpor!', 'barang.index');
    }
};
