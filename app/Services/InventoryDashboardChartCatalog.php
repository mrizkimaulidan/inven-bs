<?php

namespace App\Services;

/**
 * Define the six dashboard charts and transform their data for Blade and Chart.js.
 */
class InventoryDashboardChartCatalog
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const DEFINITIONS = [
        'registrationTrend' => [
            'title' => 'Tren Pencatatan Barang',
            'description' => 'Jumlah data barang baru yang dicatat setiap bulan.',
            'id' => 'registrationTrendChart',
            'type' => 'line',
            'dataset' => 'Barang tercatat',
            'unit' => 'data barang',
            'format' => 'number',
            'color' => 'primary',
            'trend' => true,
            'column' => 'col-lg-8 col-12',
            'height' => 120,
        ],
        'conditionDistribution' => [
            'title' => 'Distribusi Kondisi Barang',
            'description' => 'Komposisi unit berdasarkan kondisi saat ini.',
            'id' => 'conditionDistributionChart',
            'type' => 'doughnut',
            'dataset' => 'Jumlah unit',
            'unit' => 'unit',
            'format' => 'number',
            'color' => 'palette',
            'label' => 'label',
            'metric' => 'units',
            'column' => 'col-lg-4 col-12',
        ],
        'locationDistribution' => [
            'title' => 'Distribusi Unit per Lokasi',
            'description' => 'Lokasi diurutkan berdasarkan jumlah unit.',
            'id' => 'locationDistributionChart',
            'type' => 'bar',
            'dataset' => 'Jumlah unit',
            'unit' => 'unit',
            'format' => 'number',
            'color' => 'primary',
            'metric' => 'units',
        ],
        'purchaseYearDistribution' => [
            'title' => 'Nilai Inventaris per Tahun Pembelian',
            'description' => 'Nilai aset dikelompokkan berdasarkan tahun pembelian.',
            'id' => 'purchaseYearDistributionChart',
            'type' => 'bar',
            'dataset' => 'Nilai inventaris',
            'format' => 'currency',
            'color' => 'warning',
            'label' => 'year',
            'metric' => 'value',
        ],
        'highestValueItems' => [
            'title' => 'Barang dengan Nilai Tertinggi',
            'description' => 'Sepuluh data barang teratas berdasarkan nilai aset.',
            'id' => 'highestValueItemsChart',
            'type' => 'horizontalBar',
            'dataset' => 'Nilai barang',
            'format' => 'currency',
            'color' => 'success',
            'metric' => 'value',
            'item' => true,
        ],
        'fundingSourceDistribution' => [
            'title' => 'Nilai Inventaris per Sumber Dana',
            'description' => 'Nilai aset untuk setiap sumber dana.',
            'id' => 'fundingSourceDistributionChart',
            'type' => 'horizontalBar',
            'dataset' => 'Nilai inventaris',
            'format' => 'currency',
            'color' => 'palette',
            'metric' => 'value',
        ],
    ];

    /**
     * Convert aggregated dashboard series into presentation data for Blade and Chart.js.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    public function build(array $data): array
    {
        $charts = [];

        foreach (self::DEFINITIONS as $key => $definition) {
            $rawSeries = $data[$key] ?? [];
            $series = is_array($rawSeries) ? $rawSeries : [];
            $isTrend = (bool) ($definition['trend'] ?? false);
            $isItem = (bool) ($definition['item'] ?? false);
            $labelKey = (string) ($definition['label'] ?? 'name');
            $metricKey = (string) ($definition['metric'] ?? 'count');

            if ($isTrend) {
                $labels = is_array($series['labels'] ?? null) ? $series['labels'] : [];
                $values = is_array($series['values'] ?? null) ? $series['values'] : [];
            } else {
                $rows = array_filter($series, static fn (mixed $row): bool => is_array($row));

                $labels = array_map(
                    static fn (array $row): string => $isItem
                        ? ((string) ($row['itemCode'] ?? '')).' — '.((string) ($row['name'] ?? ''))
                        : (string) ($row[$labelKey] ?? ''),
                    $rows,
                );

                $values = array_map(
                    static fn (array $row): int|float => is_numeric($row[$metricKey] ?? null)
                        ? $row[$metricKey] + 0
                        : 0,
                    $rows,
                );
            }

            $charts[] = [
                'key' => $key,
                'title' => $definition['title'],
                'description' => $definition['description'],
                'chartLabel' => 'Grafik '.$definition['title'],
                'canvasId' => $definition['id'],
                'type' => $definition['type'],
                'datasetLabel' => $definition['dataset'],
                'unitLabel' => $definition['unit'] ?? null,
                'valueFormat' => $definition['format'],
                'color' => $definition['color'],
                'height' => $definition['height'] ?? 180,
                'columnClass' => $definition['column'] ?? 'col-lg-6 col-12',
                'labels' => array_values($labels),
                'values' => array_values($values),
                'variants' => $key === 'conditionDistribution'
                    ? array_column($series, 'variant')
                    : [],
            ];
        }

        return $charts;
    }
}
