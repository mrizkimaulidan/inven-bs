<?php

use App\Models\Commodity;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Load the selected commodity and its related records for the detail view.
 */
new class extends Component
{
    /**
     * The commodity instance.
     */
    public ?Commodity $commodity = null;

    /**
     * Load the selected commodity and its related records.
     */
    public function mount(int $commodityId): void
    {
        $this->commodity = Commodity::findOrFail($commodityId);

        $this->commodity->load([
            'creator',
            'updater',
            'commodityFundingSource',
            'commodityLocation',
            'brand',
            'material',
        ]);
    }

    /**
     * Resolve the icon, badge, and label styling for the commodity condition.
     *
     * @return array{icon: string, badge: string, label: string}
     */
    #[Computed]
    public function conditionStyle(): array
    {
        return $this->commodity?->condition?->style() ?? [
            'icon' => 'fa-question-circle',
            'badge' => 'badge-secondary',
            'label' => 'Tidak Diketahui',
        ];
    }
};
