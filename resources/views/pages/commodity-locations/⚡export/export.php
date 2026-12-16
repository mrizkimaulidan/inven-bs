<?php

use App\Exports\CommodityLocationsExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\CommodityLocation;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the location spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return CommodityLocation::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('ruangan', new CommodityLocationsExport, 'Data Ruangan');
    }
};
