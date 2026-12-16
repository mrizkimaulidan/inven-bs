<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasRoleFormValidation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Livewire\Form;
use RuntimeException;

/**
 * Validate role changes and synchronize the role's assigned permissions.
 */
class UpdateRoleAndPermissionForm extends Form
{
    use AuthorizesModulePermissions;
    use HasRoleFormValidation;

    /**
     * The role model instance being updated.
     */
    public ?Role $role = null;

    /**
     * The role name provided by the user.
     */
    public string $name = '';

    /**
     * The selected permission names.
     *
     * @var array<int, string>
     */
    public array $permissions = [];

    /**
     * Validate the input and persist changes to the role and its permissions.
     */
    public function update(): void
    {
        $this->authorizeModuleAction('ubah', 'peran');

        if (! $this->role instanceof Role) {
            throw new RuntimeException('Role model must be loaded before updating.');
        }

        $actor = auth()->user();

        if (! $actor instanceof User) {
            throw new RuntimeException('Authenticated user is not available.');
        }

        $this->name = trim($this->name);
        $validated = $this->validate();

        abort_unless(Role::canAssignPermissions($actor, $validated['permissions'], $this->role), 403);

        DB::transaction(function () use ($validated): void {
            $this->role->update([
                'name' => $validated['name'],
            ]);

            $this->role->syncPermissionsWithLog($validated['permissions']);
        });
    }

    /**
     * Get the validation rules for the role update form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return $this->roleRules($this->role?->id);
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->roleMessages();
    }
}
