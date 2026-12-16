<?php

use App\Models\CommodityLocation;
use Livewire\Component;

/**
 * Load the selected location and its commodity counts for the detail view.
 */
new class extends Component
{
    /**
     * The commodity location instance.
     */
    public ?CommodityLocation $commodityLocation = null;

    /**
     * Load the selected location and its related commodity statistics.
     */
    public function mount(int $commodityLocationId): void
    {
        $this->commodityLocation = CommodityLocation::query()
            ->withCommodityConditionCounts()
            ->findOrFail($commodityLocationId);
    }
};
