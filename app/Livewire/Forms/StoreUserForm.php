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
 * Validate user details and create an account with its assigned role.
 */
class StoreUserForm extends Form
{
    use AuthorizesModulePermissions;
    use HasUserFormValidation;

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
     * The password chosen for the account.
     */
    public string $password = '';

    /**
     * Confirmation of the chosen password.
     */
    public string $password_confirmation = '';

    /**
     * Validate the input and persist a new user record with its role.
     */
    public function store(): User
    {
        $this->authorizeModuleAction('tambah', 'pengguna');

        $this->name = trim($this->name);
        $this->email = strtolower(trim($this->email));

        $validated = $this->validate();

        /** @var Role $role */
        $role = Role::query()->with('permissions')->findOrFail($validated['role_id']);
        $actor = auth()->user();

        if (! $actor instanceof User) {
            throw new RuntimeException('Authenticated user is not available.');
        }

        abort_unless($role->isAssignableBy($actor), 403);

        return DB::transaction(static function () use ($validated, $role): User {
            /** @var User $user */
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->syncRoleWithLog($role);

            return $user;
        });
    }

    /**
     * Get the validation rules for the user form.
     *
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return $this->userRules();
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
