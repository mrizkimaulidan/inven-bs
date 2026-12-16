<?php

use App\Livewire\Concerns\WithCommodityFormOptions;
use App\Livewire\Forms\UpdateCommodityForm;
use App\Models\Commodity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Load commodity options, preview images, and save commodity changes.
 */
new class extends Component
{
    use WithCommodityFormOptions;
    use WithFileUploads;

    /**
     * The data being updated.
     */
    public Commodity $commodity;

    /**
     * The form instance.
     */
    public UpdateCommodityForm $form;

    /**
     * Load the commodity and populate the edit form with its current values.
     */
    public function mount(Commodity $commodity): void
    {
        $this->commodity = $commodity;
        $this->form->fillFromModel($commodity);
    }

    /**
     * Preview URL for the image.
     * Priority: new upload (temporary) -> persisted image -> null.
     */
    #[Computed]
    public function imagePreview(): ?string
    {
        if ($this->form->image) {
            return $this->form->image->temporaryUrl();
        }

        $path = $this->commodity->image;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return Storage::disk('public')->exists($path)
            ? Storage::url($path)
            : asset('img/example-image.jpg');
    }

    /**
     * Reset form fields back to the current commodity values.
     */
    public function resetForm(): void
    {
        $this->form->fillFromModel($this->commodity);
        $this->resetValidation();
    }

    /**
     * Update the specified resource in storage.
     */
    public function edit(): void
    {
        $this->form->update();

        session()->flash('success', 'Data barang berhasil diubah!');

        $this->redirect(route('barang.index'), navigate: true);
    }

    /**
     * Render the component with a dynamic page title.
     */
    public function render(): View
    {
        return $this->view()->title("Ubah Data Barang: {$this->commodity->name}");
    }
};
