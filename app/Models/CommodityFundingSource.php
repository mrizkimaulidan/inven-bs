<?php

namespace App\Models;

use App\AuditableModel;
use App\HasCommodityConditionCounts;
use App\HasLogActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represent funding sources and define their commodity relationship and search scope.
 */
#[Fillable([
    'name',
    'description',
])]
class CommodityFundingSource extends Model implements AuditableModel
{
    use HasCommodityConditionCounts, HasFactory, HasLogActivity;

    /**
     * Get the commodities associated with the funding source.
     *
     * @return HasMany<Commodity, $this>
     */
    public function commodities(): HasMany
    {
        return $this->hasMany(Commodity::class);
    }

    /**
     * Apply the search filter to the funding source query.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    public function search(Builder $query, string $searchQuery): void
    {
        $query->whereAny(['name', 'description'], 'like', '%'.$searchQuery.'%');
    }
}
