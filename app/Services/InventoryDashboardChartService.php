<?php

namespace App\Services;

use App\Enums\CommodityCondition;
use App\Models\Commodity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Aggregate inventory query builders into chart series datasets for the dashboard.
 */
class InventoryDashboardChartService
{
    private const TREND_MONTHS = 6;

    private const HIGHEST_VALUE_ITEMS_LIMIT = 10;

    /**
     * Allowed dimension tables mapped to their foreign key column on `commodities`.
     *
     * @var array<string, string>
     */
    private const DIMENSION_FOREIGN_KEYS = [
        'commodity_locations' => 'commodity_location_id',
        'commodity_funding_sources' => 'commodity_funding_source_id',
    ];

    /** @param Builder<Commodity> $query
     * @return array<string, mixed>
     */
    public function getChartData(Builder $query): array
    {
        $locations = $this->groupDimension($query, 'commodity_locations', 'commodity_location_id');
        $fundingSources = $this->groupDimension($query, 'commodity_funding_sources', 'commodity_funding_source_id');
        $years = $this->groupPurchaseYears($query);
        $conditions = $this->groupConditions($query);

        return [
            'conditionDistribution' => $this->conditionRows($conditions),
            'registrationTrend' => $this->registrationTrend($query),
            'locationDistribution' => $this->pick($locations, ['id', 'name', 'units'], 'units'),
            'fundingSourceDistribution' => $this->pick($fundingSources, ['id', 'name', 'value'], 'value'),
            'purchaseYearDistribution' => $this->pick($years, ['year', 'value']),
            'highestValueItems' => $this->highestValueItems($query),
        ];
    }

    /**
     * Group commodity metrics by a dimension table and its foreign key.
     *
     * @param  Builder<Commodity>  $query
     * @return list<array<string, int|float|string>>
     */
    private function groupDimension(Builder $query, string $table, string $foreignKey): array
    {
        if (! isset(self::DIMENSION_FOREIGN_KEYS[$table]) || self::DIMENSION_FOREIGN_KEYS[$table] !== $foreignKey) {
            throw new LogicException("Unsupported dimension configuration for [{$table}].");
        }

        /** @var list<array<string, int|float|string>> $rows */
        $rows = (clone $query)
            ->toBase()
            ->join($table, $table.'.id', '=', 'commodities.'.$foreignKey)
            ->select($table.'.id', $table.'.name')
            ->selectRaw('SUM(commodities.quantity) AS unit_count, SUM(commodities.total_price) AS inventory_value')
            ->groupBy($table.'.id', $table.'.name')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'units' => (int) $row->unit_count,
                'value' => (float) $row->inventory_value,
            ])
            ->all();

        return $rows;
    }

    /**
     * Group commodity metrics by purchase year in descending order.
     *
     * @param  Builder<Commodity>  $query
     * @return list<array<string, int|float>>
     */
    private function groupPurchaseYears(Builder $query): array
    {
        /** @var list<array<string, int|float>> $rows */
        $rows = (clone $query)
            ->toBase()
            ->select('commodities.purchase_year')
            ->selectRaw('SUM(commodities.total_price) AS inventory_value')
            ->groupBy('commodities.purchase_year')
            ->orderByDesc('commodities.purchase_year')
            ->get()
            ->map(static fn (object $row): array => [
                'year' => (int) $row->purchase_year,
                'value' => (float) $row->inventory_value,
            ])
            ->all();

        return $rows;
    }

    /**
     * Group commodity metrics by condition enum value.
     *
     * @param  Builder<Commodity>  $query
     * @return array<int, array{units: int}>
     */
    private function groupConditions(Builder $query): array
    {
        /** @var array<int, array{units: int}> $grouped */
        $grouped = (clone $query)
            ->toBase()
            ->select('commodities.condition')
            ->selectRaw('SUM(commodities.quantity) AS unit_count')
            ->groupBy('commodities.condition')
            ->get()
            ->mapWithKeys(static function (object $row): array {
                $condition = $row->condition instanceof CommodityCondition
                    ? $row->condition->value
                    : (int) $row->condition;

                return [
                    $condition => [
                        'units' => (int) $row->unit_count,
                    ],
                ];
            })
            ->all();

        return $grouped;
    }

    /**
     * Format condition metric rows across all enum cases.
     *
     * @param  array<int, array{units: int}>  $conditions
     * @return list<array<string, int|float|string>>
     */
    private function conditionRows(array $conditions): array
    {
        return array_map(
            static function (CommodityCondition $condition) use ($conditions): array {
                $row = $conditions[$condition->value] ?? ['units' => 0];

                return [
                    'value' => $condition->value,
                    'label' => $condition->label(),
                    'units' => $row['units'],
                    'variant' => match ($condition) {
                        CommodityCondition::GOOD => 'success',
                        CommodityCondition::POOR => 'warning',
                        CommodityCondition::HEAVILY_DAMAGED => 'danger',
                    },
                ];
            },
            CommodityCondition::cases(),
        );
    }

    /**
     * Sort rows by an optional metric descending and filter keys to the requested fields.
     *
     * @param  list<array<string, int|float|string>>  $rows
     * @param  list<string>  $fields
     * @return list<array<string, int|float|string>>
     */
    private function pick(array $rows, array $fields, ?string $sortBy = null): array
    {
        if ($sortBy !== null) {
            usort(
                $rows,
                static fn (array $first, array $second): int => ($second[$sortBy] ?? 0) <=> ($first[$sortBy] ?? 0),
            );
        }

        $allowedKeys = array_flip($fields);

        return array_map(
            static fn (array $row): array => array_intersect_key($row, $allowedKeys),
            $rows,
        );
    }

    /**
     * Build monthly trend series for newly registered commodity records.
     *
     * @param  Builder<Commodity>  $query
     * @return array{labels: list<string>, values: list<int>}
     */
    private function registrationTrend(Builder $query): array
    {
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', commodities.created_at)",
            'mysql', 'mariadb' => "DATE_FORMAT(commodities.created_at, '%Y-%m')",
            'pgsql' => "TO_CHAR(commodities.created_at, 'YYYY-MM')",
            default => throw new LogicException('Unsupported database driver for inventory dashboard trend.'),
        };
        $firstMonth = CarbonImmutable::now()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);
        $rowsByMonth = (clone $query)
            ->toBase()
            ->where('commodities.created_at', '>=', $firstMonth)
            ->selectRaw($monthExpression.' AS month, COUNT(*) AS record_count')
            ->groupByRaw($monthExpression)
            ->get()
            ->keyBy('month');
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $labels = [];
        $records = [];

        for ($offset = 0; $offset < self::TREND_MONTHS; $offset++) {
            $month = $firstMonth->addMonths($offset);
            $row = $rowsByMonth->get($month->format('Y-m'));
            $labels[] = $monthNames[(int) $month->format('n') - 1].' '.$month->format('Y');
            $records[] = (int) ($row?->record_count ?? 0);
        }

        return ['labels' => $labels, 'values' => $records];
    }

    /**
     * Retrieve the ten commodities with the highest total inventory value.
     *
     * @param  Builder<Commodity>  $query
     * @return list<array{id: int, itemCode: string, name: string, value: float}>
     */
    private function highestValueItems(Builder $query): array
    {
        /** @var list<array{id: int, itemCode: string, name: string, value: float}> $items */
        $items = (clone $query)
            ->toBase()
            ->select(['commodities.id', 'commodities.item_code', 'commodities.name', 'commodities.total_price'])
            ->orderByDesc('commodities.total_price')
            ->orderBy('commodities.id')
            ->limit(self::HIGHEST_VALUE_ITEMS_LIMIT)
            ->get()
            ->map(static fn (object $item): array => [
                'id' => (int) $item->id,
                'itemCode' => (string) $item->item_code,
                'name' => (string) $item->name,
                'value' => (float) $item->total_price,
            ])
            ->all();

        return $items;
    }
}
