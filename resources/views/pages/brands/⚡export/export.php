<?php

use App\Exports\BrandsExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\Brand;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the brand spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return Brand::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('merek', new BrandsExport, 'Data Merek');
    }
};
