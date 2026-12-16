<?php

use App\Exports\CommodityFundingSourcesExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\CommodityFundingSource;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the funding source spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return CommodityFundingSource::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('perolehan', new CommodityFundingSourcesExport, 'Data Perolehan');
    }
};
