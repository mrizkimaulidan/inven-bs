<?php

namespace App\Models;

use App\AuditableModel;
use App\HasLogActivity;
use App\Services\LogService;
use BackedEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Application role model extending Spatie's Role with audit trail logging.
 *
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Permission> $permissions
 * @property-read Collection<int, User> $users
 */
class Role extends SpatieRole implements AuditableModel
{
    use HasLogActivity;

    /**
     * The attributes that should be tracked in the audit log.
     *
     * Explicitly defined because Spatie's Role model uses `$guarded` instead of `$fillable`.
     *
     * @var list<string>
     */
    protected array $loggable = [
        'name',
        'guard_name',
    ];

    /**
     * The logical log channel name for role audit entries.
     */
    protected string $logName = 'role';

    /**
     * Determine whether the actor may receive this role.
     */
    public function isAssignableBy(User $actor): bool
    {
        return $this->permissions->pluck('name')
            ->diff($actor->getAllPermissions()->pluck('name'))
            ->isEmpty();
    }

    /**
     * Determine whether the actor may assign the requested permissions.
     *
     * @param  array<int, string>  $permissionNames
     */
    public static function canAssignPermissions(User $actor, array $permissionNames, ?self $existingRole = null): bool
    {
        $assignablePermissions = $actor->getAllPermissions()->pluck('name');

        if ($existingRole !== null) {
            $assignablePermissions = $assignablePermissions->merge($existingRole->permissions()->pluck('name'));
        }

        return collect($permissionNames)->diff($assignablePermissions)->isEmpty();
    }

    /**
     * Synchronize the role's permissions and record any changes in the audit log.
     *
     * @param  array<int, string|int|PermissionContract|BackedEnum>  $permissions
     */
    public function syncPermissionsWithLog(array $permissions): void
    {
        /** @var list<string> $oldPermissions */
        $oldPermissions = $this->permissions()
            ->pluck('name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->sort()
            ->values()
            ->all();

        $this->syncPermissions($permissions);

        /** @var list<string> $newPermissions */
        $newPermissions = $this->permissions()
            ->pluck('name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->sort()
            ->values()
            ->all();

        if ($oldPermissions !== $newPermissions) {
            app(LogService::class)->log(
                event: "{$this->getMorphClass()}.permissions_updated",
                description: 'Role Permissions Updated',
                subject: $this,
                diff: [
                    'permissions' => [
                        'old' => $oldPermissions,
                        'new' => $newPermissions,
                    ],
                ],
                logName: $this->getLogName(),
            );
        }
    }
}
