<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Livewire\Concerns\HasUserFormValidation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Form;
use RuntimeException;

/**
 * Validate user changes and synchronize the user's assigned role.
 */
class UpdateUserForm extends Form
{
    use AuthorizesModulePermissions;
    use HasUserFormValidation;

    /**
     * The user model instance being updated.
     */
    public User $user;

    /**
     * The selected role ID.
     */
    public int $role_id = 0;

    /**
     * The user's full name.
     */
    public string $name = '';

    /**
     * The user's email address.
     */
    public string $email = '';

    /**
     * The new password for the account.
     */
    public string $password = '';

    /**
     * Confirmation of the new password.
     */
    public string $password_confirmation = '';

    /**
     * Validate the input and persist changes to the user record and role.
     */
    public function update(): User
    {
        $this->authorizeModuleAction('ubah', 'pengguna');

        $this->name = trim($this->name);
        $this->email = strtolower(trim($this->email));

        $validated = $this->validate();

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        $currentRoleId = $this->user->roles()->value('roles.id');
        $roleToAssign = null;

        if ((int) $this->role_id !== (int) $currentRoleId) {
            $actor = auth()->user();

            if (! $actor instanceof User) {
                throw new RuntimeException('Authenticated user is not available.');
            }

            /** @var Role $roleToAssign */
            $roleToAssign = Role::query()->with('permissions')->findOrFail($this->role_id);
            abort_unless($roleToAssign->isAssignableBy($actor), 403);
        }

        if ($this->password !== '') {
            $userData['password'] = $this->password;
        }

        return DB::transaction(function () use ($userData, $roleToAssign): User {
            $this->user->update($userData);

            if ($roleToAssign !== null) {
                $this->user->syncRoleWithLog($roleToAssign);
            }

            return $this->user;
        });
    }

    /**
     * Get the validation rules for the user update form.
     *
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return $this->userRules($this->user->id);
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->userMessages();
    }
}
