<?php

use App\Models\CommodityFundingSource;
use Livewire\Component;

/**
 * Load the selected funding source and its commodity counts for the detail view.
 */
new class extends Component
{
    /**
     * The funding source being displayed.
     */
    public ?CommodityFundingSource $commodityFundingSource = null;

    /**
     * Load the selected funding source and its related commodity statistics.
     */
    public function mount(int $commodityFundingSourceId): void
    {
        $this->commodityFundingSource = CommodityFundingSource::query()
            ->withCommodityConditionCounts()
            ->findOrFail($commodityFundingSourceId);
    }
};
