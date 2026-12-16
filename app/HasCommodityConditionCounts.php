<?php

namespace App;

use App\Enums\CommodityCondition;
use Illuminate\Database\Eloquent\Builder;

/**
 * Provide a reusable query scope for counting related commodities by condition.
 */
trait HasCommodityConditionCounts
{
    /**
     * Include total and per-condition commodity counts on the query.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithCommodityConditionCounts(Builder $query): void
    {
        $query->withCount([
            'commodities',
            'commodities as good_conditions_count' => static fn (Builder $query): Builder => $query
                ->where('condition', CommodityCondition::GOOD),
            'commodities as poor_conditions_count' => static fn (Builder $query): Builder => $query
                ->where('condition', CommodityCondition::POOR),
            'commodities as heavily_damaged_conditions_count' => static fn (Builder $query): Builder => $query
                ->where('condition', CommodityCondition::HEAVILY_DAMAGED),
        ]);
    }
}
