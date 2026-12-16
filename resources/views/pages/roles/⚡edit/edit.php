<?php

use App\Livewire\Concerns\WithRolePermissions;
use App\Livewire\Forms\UpdateRoleAndPermissionForm;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

/**
 * Load a role, synchronize permission selection, and save its changes.
 */
new #[Title('Halaman Ubah Data Peran & Hak Akses')] class extends Component
{
    use WithRolePermissions;

    /**
     * The role being updated.
     */
    public ?Role $role = null;

    /**
     * The form instance.
     */
    public UpdateRoleAndPermissionForm $form;

    /**
     * Load the role and populate its current name and permissions.
     */
    public function mount(Role $role): void
    {
        $this->role = $role;

        $this->form->fill([
            'role' => $role,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->all(),
        ]);

        $this->updatedFormPermissions();
    }

    /**
     * Get permissions available to the current user combined with the role's existing permissions.
     *
     * @return Collection<int, Permission>
     */
    #[Computed]
    public function permissions(): Collection
    {
        $userPermissions = auth()->user()?->getAllPermissions()->pluck('name')->all() ?? [];
        $rolePermissions = $this->role?->permissions?->pluck('name')->all() ?? [];

        $assignablePermissions = array_values(array_unique(array_merge(
            $userPermissions,
            $rolePermissions,
        )));

        if ($assignablePermissions === []) {
            return new Collection;
        }

        return Permission::query()
            ->whereIn('name', $assignablePermissions)
            ->get(['id', 'name']);
    }

    /**
     * Update the role along with its assigned permissions.
     */
    public function save(): void
    {
        $this->form->update();

        session()->flash('success', 'Peran berhasil diperbarui.');

        $this->redirect(route('peran-dan-hak-akses.index'), navigate: true);
    }
};
