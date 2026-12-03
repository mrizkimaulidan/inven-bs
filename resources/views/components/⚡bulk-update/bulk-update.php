<?php

use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Initialize and submit the bulk-update modal for a single static column.
 */
new class extends Component
{
    /**
     * The label shown for the selected resource.
     */
    #[Locked]
    public string $resourceLabel = '';

    /**
     * Selected record labels to display for confirmation.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $records = [];

    /**
     * The selected target value for the static column.
     */
    #[Validate('required')]
    public string $value = '';

    /**
     * Initialize the bulk-update modal.
     *
     * @param  array<int, mixed>  $records
     * @param  array<int, array{id: string, name: string}>  $options
     */
    public function mount(string $resourceLabel, array $records, array $options = []): void
    {
        $this->resourceLabel = trim($resourceLabel);
        $this->records = array_values(array_map(
            static fn (mixed $record): string => (string) $record,
            $records,
        ));
    }

    /**
     * Dispatch the confirmed bulk update payload to the parent component.
     */
    public function submit(): void
    {
        $this->validate();

        $this->dispatch('confirmBulkUpdate', column: 'commodity_location_id', value: $this->value);
    }
};
