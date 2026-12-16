<?php

use App\Imports\CommodityFundingSourcesImport;
use App\Livewire\Concerns\WithSpreadsheetImport;
use Livewire\Component;

/**
 * Validate the uploaded spreadsheet, import funding source rows, and redirect after success.
 */
new class extends Component
{
    use WithSpreadsheetImport;

    /**
     * Import the uploaded spreadsheet and redirect to the listing.
     */
    public function import(): void
    {
        $this->handleImport('perolehan', new CommodityFundingSourcesImport, 'Data perolehan berhasil diimpor!', 'perolehan.index');
    }
};
