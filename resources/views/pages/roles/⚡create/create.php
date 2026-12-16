<?php

use App\Livewire\Concerns\WithRolePermissions;
use App\Livewire\Forms\StoreRoleAndPermissionForm;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

/**
 * Group permissions, synchronize selection state, and save the role.
 */
new class extends Component
{
    use WithRolePermissions;

    /**
     * The form instance.
     */
    public StoreRoleAndPermissionForm $form;

    /**
     * Get permissions assigned or available to the current user.
     *
     * @return Collection<int, Permission>
     */
    #[Computed]
    public function permissions(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return new Collection;
        }

        $permissionNames = $user->getAllPermissions()->pluck('name')->all();

        if ($permissionNames === []) {
            return new Collection;
        }

        return Permission::query()
            ->whereIn('name', $permissionNames)
            ->get(['id', 'name']);
    }

    /**
     * Persist the new role along with its assigned permissions.
     */
    public function save(): void
    {
        $this->form->store();

        session()->flash('success', 'Peran berhasil ditambahkan.');

        $this->redirect(route('peran-dan-hak-akses.index'), navigate: true);
    }
};
