<?php

use App\Livewire\Forms\StoreUserForm;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Load assignable roles and create a user with the selected role.
 */
new class extends Component
{
    /**
     * The form instance.
     */
    public StoreUserForm $form;

    /**
     * Get the roles available for assignment.
     *
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return Role::query()
            ->select(['id', 'name', 'guard_name'])
            ->with('permissions:id,name')
            ->get()
            ->filter(static fn (Role $role): bool => $role->isAssignableBy($user))
            ->values();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function save(): void
    {
        $this->form->store();

        session()->flash('success', 'Data pengguna berhasil ditambahkan!');

        $this->redirect(route('pengguna.index'), navigate: true);
    }
};
