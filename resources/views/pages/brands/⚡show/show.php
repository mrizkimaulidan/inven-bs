<?php

use App\Models\Brand;
use Livewire\Component;

/**
 * Load the selected brand and its commodity counts for the detail view.
 */
new class extends Component
{
    /**
     * The brand being displayed.
     */
    public ?Brand $brand = null;

    /**
     * Load the selected brand and its related commodity statistics.
     */
    public function mount(int $brandId): void
    {
        $this->brand = Brand::query()
            ->withCommodityConditionCounts()
            ->findOrFail($brandId);
    }
};
