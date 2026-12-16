<?php

use App\Exports\CommoditiesExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\Commodity;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the commodity spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return Commodity::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('barang', new CommoditiesExport, 'Data Barang');
    }
};
