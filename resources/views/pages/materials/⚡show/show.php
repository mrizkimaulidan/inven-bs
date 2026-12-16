<?php

use App\Models\Material;
use Livewire\Component;

/**
 * Load the selected material and its commodity counts for the detail view.
 */
new class extends Component
{
    /**
     * The material instance.
     */
    public ?Material $material = null;

    /**
     * Load the selected material and its related commodity statistics.
     */
    public function mount(int $materialId): void
    {
        $this->material = Material::query()
            ->withCommodityConditionCounts()
            ->findOrFail($materialId);
    }
};
