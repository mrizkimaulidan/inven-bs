<?php

namespace App\Http\Controllers;

use App\Enums\CommodityCondition;
use App\Models\Brand;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handle PDF reporting actions for brand records.
 */
class BrandController extends Controller
{
    /**
     * Generate and stream a PDF document containing all brands and commodity counts.
     */
    public function generateAllPdf(): Response
    {
        $rows = Brand::query()
            ->select(['id', 'name'])
            ->withCommodityConditionCounts()
            ->orderBy('name')
            ->get()
            ->map(static fn (Brand $brand): array => [
                $brand->name,
                $brand->commodities_count,
                $brand->good_conditions_count,
                $brand->poor_conditions_count,
                $brand->heavily_damaged_conditions_count,
            ]);

        return $this->streamCatalogPdf(
            title: 'Daftar Merek',
            headers: [
                'Nama Merek',
                'Total Barang',
                CommodityCondition::GOOD->label(),
                CommodityCondition::POOR->label(),
                CommodityCondition::HEAVILY_DAMAGED->label(),
            ],
            rows: $rows,
            filename: 'merek.pdf',
        );
    }
}
