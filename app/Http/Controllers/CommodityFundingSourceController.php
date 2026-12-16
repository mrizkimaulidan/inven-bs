<?php

namespace App\Http\Controllers;

use App\Enums\CommodityCondition;
use App\Models\CommodityFundingSource;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handle PDF reporting actions for commodity funding source records.
 */
class CommodityFundingSourceController extends Controller
{
    /**
     * Generate and stream a PDF document containing all funding sources and commodity counts.
     */
    public function generateAllPdf(): Response
    {
        $rows = CommodityFundingSource::query()
            ->select(['id', 'name', 'description'])
            ->withCommodityConditionCounts()
            ->orderBy('name')
            ->get()
            ->map(static fn (CommodityFundingSource $source): array => [
                $source->name,
                $source->description ?: '-',
                $source->commodities_count,
                $source->good_conditions_count,
                $source->poor_conditions_count,
                $source->heavily_damaged_conditions_count,
            ]);

        return $this->streamCatalogPdf(
            title: 'Daftar Perolehan',
            headers: [
                'Nama Perolehan',
                'Deskripsi',
                'Total Barang',
                CommodityCondition::GOOD->label(),
                CommodityCondition::POOR->label(),
                CommodityCondition::HEAVILY_DAMAGED->label(),
            ],
            rows: $rows,
            filename: 'perolehan.pdf',
        );
    }
}
