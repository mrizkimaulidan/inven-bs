<?php

namespace App\Livewire\Concerns;

use App\Enums\CommodityCondition;
use App\Models\Brand;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;

/**
 * Provide shared select options and total price calculations for commodity create and edit pages.
 */
trait WithCommodityFormOptions
{
    /**
     * Get a listing of the commodity funding sources.
     *
     * @return Collection<int, CommodityFundingSource>
     */
    #[Computed]
    public function commodityFundingSources(): Collection
    {
        return CommodityFundingSource::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the materials.
     *
     * @return Collection<int, Material>
     */
    #[Computed]
    public function materials(): Collection
    {
        return Material::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the brands.
     *
     * @return Collection<int, Brand>
     */
    #[Computed]
    public function brands(): Collection
    {
        return Brand::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the commodity locations.
     *
     * @return Collection<int, CommodityLocation>
     */
    #[Computed]
    public function commodityLocations(): Collection
    {
        return CommodityLocation::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get a listing of the commodity condition options.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function conditions(): array
    {
        return CommodityCondition::options();
    }

    /**
     * Get the total price formatted as Indonesian Rupiah.
     */
    #[Computed]
    public function totalPriceFormatted(): string
    {
        return Number::currency($this->totalPrice, in: 'IDR', locale: 'id');
    }

    /**
     * Get the total price spelled out in Indonesian words.
     */
    #[Computed]
    public function totalInWords(): string
    {
        if ($this->totalPrice <= 0) {
            return '';
        }

        return Number::withLocale('id', fn (): string => ucfirst(Number::spell($this->totalPrice)));
    }

    /**
     * Get the raw total price.
     */
    #[Computed]
    public function totalPrice(): float
    {
        $quantity = is_numeric($this->form->quantity ?? null) ? (float) $this->form->quantity : 0.0;
        $unitPrice = is_numeric($this->form->unit_price ?? null) ? (float) $this->form->unit_price : 0.0;

        return max(0.0, $quantity) * max(0.0, $unitPrice);
    }
}
