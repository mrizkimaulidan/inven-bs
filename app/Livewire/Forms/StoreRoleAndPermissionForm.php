<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesModulePermissions;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Livewire\Form;
use RuntimeException;

/**
 * Validate role details and persist a new role with assigned permissions.
 */
class StoreRoleAndPermissionForm extends Form
{
    use AuthorizesModulePermissions;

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
     * Validate the input and persist a new role with its assigned permissions.
     */
    public function store(): void
    {
        $this->authorizeModuleAction('tambah', 'peran');

        $this->name = trim($this->name);
        $validated = $this->validate();

        $user = auth()->user();

        if (! $user instanceof User) {
            throw new RuntimeException('Authenticated user is not available.');
        }

        abort_unless(Role::canAssignPermissions($user, $validated['permissions']), 403);

        DB::transaction(static function () use ($validated): void {
            /** @var Role $role */
            $role = Role::query()->create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissionsWithLog($validated['permissions']);
        });
    }

    /**
     * Get the validation rules for the role and permission form.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255', 'unique:roles,name'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    /**
     * Get the custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Nama peran wajib diisi!',
            'name.string' => 'Nama peran harus berupa teks!',
            'name.min' => 'Nama peran minimal :min karakter!',
            'name.max' => 'Nama peran maksimal :max karakter!',
            'name.unique' => 'Nama peran sudah digunakan!',
            'permissions.required' => 'Hak akses wajib dipilih minimal satu!',
            'permissions.array' => 'Hak akses tidak valid!',
            'permissions.min' => 'Hak akses minimal :min dipilih!',
            'permissions.*.string' => 'Hak akses tidak valid!',
            'permissions.*.exists' => 'Hak akses tidak ditemukan!',
        ];
    }
}
