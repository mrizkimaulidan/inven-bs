<?php

use App\Enums\CommodityCondition;
use App\Livewire\Concerns\WithCommodityFormOptions;
use App\Livewire\Forms\StoreCommodityForm;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Load commodity options, calculate totals, and save the commodity and image.
 */
new #[Title('Halaman Tambah Data Barang')] class extends Component
{
    use WithCommodityFormOptions;
    use WithFileUploads;

    /**
     * The form instance.
     */
    public StoreCommodityForm $form;

    /**
     * The available commodity condition options.
     *
     * @var array<string, string>
     */
    public array $conditions = [];

    /**
     * Load the available condition options for the form.
     */
    public function mount(): void
    {
        $this->conditions = CommodityCondition::options();
    }

    /**
     * Preview URL for the uploaded image.
     */
    #[Computed]
    public function imagePreview(): ?string
    {
        return $this->form->image ? $this->form->image->temporaryUrl() : null;
    }

    /**
     * Reset form fields and clear validation errors.
     */
    public function resetForm(): void
    {
        $this->form->reset();
        $this->resetValidation();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function save(): void
    {
        $this->form->store();

        session()->flash('success', 'Data barang berhasil ditambahkan!');

        $this->redirect(route('barang.index'), navigate: true);
    }
};
