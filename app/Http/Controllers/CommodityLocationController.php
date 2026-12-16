<?php

namespace App\Http\Controllers;

use App\Enums\CommodityCondition;
use App\Models\CommodityLocation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handle PDF reporting actions for commodity location records.
 */
class CommodityLocationController extends Controller
{
    /**
     * Generate and stream a PDF document containing all locations and commodity counts.
     */
    public function generateAllPdf(): Response
    {
        $rows = CommodityLocation::query()
            ->select(['id', 'name', 'description'])
            ->withCommodityConditionCounts()
            ->orderBy('name')
            ->get()
            ->map(static fn (CommodityLocation $location): array => [
                $location->name,
                $location->description ?: '-',
                $location->commodities_count,
                $location->good_conditions_count,
                $location->poor_conditions_count,
                $location->heavily_damaged_conditions_count,
            ]);

        return $this->streamCatalogPdf(
            title: 'Daftar Ruangan',
            headers: [
                'Nama Ruangan',
                'Deskripsi',
                'Total Barang',
                CommodityCondition::GOOD->label(),
                CommodityCondition::POOR->label(),
                CommodityCondition::HEAVILY_DAMAGED->label(),
            ],
            rows: $rows,
            filename: 'ruangan.pdf',
        );
    }
}
