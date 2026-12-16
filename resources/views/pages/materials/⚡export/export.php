<?php

use App\Exports\MaterialsExport;
use App\Livewire\Concerns\WithSpreadsheetExport;
use App\Models\Material;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Validate the export format and download the material spreadsheet.
 */
new class extends Component
{
    use WithSpreadsheetExport;

    #[Computed]
    public function totalRows(): int
    {
        return Material::count();
    }

    public function export(): BinaryFileResponse
    {
        return $this->handleExport('bahan', new MaterialsExport, 'Data Bahan');
    }
};
