<?php

use App\Imports\CommodityLocationsImport;
use App\Livewire\Concerns\WithSpreadsheetImport;
use Livewire\Component;

/**
 * Validate the uploaded spreadsheet, import location rows, and redirect after success.
 */
new class extends Component
{
    use WithSpreadsheetImport;

    /**
     * Import the uploaded spreadsheet and redirect to the listing.
     */
    public function import(): void
    {
        $this->handleImport('ruangan', new CommodityLocationsImport, 'Data ruangan berhasil diimpor!', 'ruangan.index');
    }
};
