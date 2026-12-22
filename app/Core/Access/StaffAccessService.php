<?php

namespace App\Core\Access;

use App\Core\Audit\CrmAuditService;
use App\Core\Models\User;
use App\Core\Access\ModulePermissionRegistry;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffAccessService
{
    public function __construct(
        protected CrmAuditService $audit,
    ) {}

    public function canManageStaff(User $actor): bool
    {
        return ($actor->is_active ?? true) && $actor->hasModulePermission('crm.staff_access');
    }

    public function canManageTarget(User $actor, User $target): bool
    {
        if (! $this->canManageStaff($actor)) {
            return false;
        }

        if (! $target->isStaff()) {
            return false;
        }

        if ($target->role === User::ROLE_SUPER_ADMIN && $actor->role !== User::ROLE_SUPER_ADMIN) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public function assignableRolesFor(User $actor): array
    {
        $roles = User::staffRoles();
        if ($actor->role !== User::ROLE_SUPER_ADMIN) {
            unset($roles[User::ROLE_SUPER_ADMIN]);
        }

        return $roles;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createEmployee(User $actor, array $data, bool $sendInvite = true): User
    {
        if (! $this->canManageStaff($actor)) {
            throw new AuthorizationException('You are not authorized to add employees.');
        }

        $role = (string) ($data['role'] ?? User::ROLE_AGENT);
        $this->assertAssignableRole($actor, $role);

        $permissions = $this->resolvePermissionsPayload($data);
        $plainPassword = filled($data['password'] ?? null)
            ? (string) $data['password']
            : Str::random(32);

        $employee = DB::transaction(function () use ($actor, $data, $role, $permissions, $plainPassword, $sendInvite): User {
            $user = new User();
            $user->forceFill([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                'role' => $role,
                'permissions' => $permissions,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'password' => Hash::make($plainPassword),
                'email_verified_at' => now(),
                'invited_at' => $sendInvite ? now() : null,
            ])->save();

            $this->audit->log($actor, $user, 'employee_created', [], [
                'email' => $user->email,
                'role' => $user->role,
                'permissions' => $user->permissions,
                'is_active' => $user->is_active,
            ]);

            return $user;
        });

        if ($sendInvite && $employee->is_active && ($employee->hasAnyCrmModulePermission() || $employee->hasAnyAdminModulePermission())) {
            $this->dispatchPasswordSetupEmail($employee);
        }

        return $employee;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateEmployeeAccess(User $actor, User $target, array $data): User
    {
        if (! $this->canManageTarget($actor, $target)) {
            throw new AuthorizationException('You are not authorized to modify this employee.');
        }

        $newRole = array_key_exists('role', $data) ? (string) $data['role'] : (string) $target->role;
        $this->assertAssignableRole($actor, $newRole);

        $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $target->is_active;

        $hasPermissionsInput = array_key_exists('permissions', $data) || array_key_exists('access_mode', $data);
        $newPermissions = $hasPermissionsInput
            ? $this->resolvePermissionsPayload($data)
            : $target->permissions;

        if ($actor->id === $target->id) {
            if (! $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'You cannot deactivate your own active account.',
                ]);
            }

            if ($newRole !== $target->role && $actor->role === User::ROLE_SUPER_ADMIN) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot demote your own Super Admin role.',
                ]);
            }

            $simulated = clone $target;
            $simulated->role = $newRole;
            $simulated->permissions = $newPermissions;
            $simulated->is_active = true;

            if (! $simulated->hasModulePermission('crm.staff_access')) {
                throw ValidationException::withMessages([
                    'permissions' => 'You cannot remove Employees & Access Control permission from your own account.',
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $target, $data, $newRole, $newActive, $newPermissions): User {
            $oldSnapshot = [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'permissions' => $target->permissions,
                'is_active' => $target->is_active,
            ];

            $updates = [
                'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $target->name,
                'email' => array_key_exists('email', $data) ? strtolower(trim((string) $data['email'])) : $target->email,
                'phone' => array_key_exists('phone', $data)
                    ? (filled($data['phone']) ? trim((string) $data['phone']) : null)
                    : $target->phone,
                'role' => $newRole,
                'permissions' => $newPermissions,
                'is_active' => $newActive,
            ];

            if (! $newActive && $target->is_active) {
                $updates['deactivated_at'] = now();
                $updates['deactivated_by_user_id'] = $actor->id;
                $updates['remember_token'] = Str::random(60);
            } elseif ($newActive && ! $target->is_active) {
                $updates['deactivated_at'] = null;
                $updates['deactivated_by_user_id'] = null;
            }

            if (filled($data['password'] ?? null)) {
                $updates['password'] = Hash::make((string) $data['password']);
            }

            $target->forceFill($updates)->save();

            if (! $newActive) {
                $this->revokeUserSessions($target);
            }

            $this->audit->log($actor, $target, 'employee_access_updated', $oldSnapshot, [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
                'permissions' => $target->permissions,
                'is_active' => $target->is_active,
            ]);

            return $target->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function deactivateEmployee(User $actor, User $target, ?string $reason = null): User
    {
        if (! $this->canManageTarget($actor, $target)) {
            throw new AuthorizationException('You are not authorized to deactivate this employee.');
        }

        if ($actor->id === $target->id) {
            throw new AuthorizationException('You cannot deactivate your own account.');
        }

        return DB::transaction(function () use ($actor, $target, $reason): User {
            $old = [
                'is_active' => $target->is_active,
                'deactivated_at' => $target->deactivated_at?->toIso8601String(),
            ];

            $target->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by_user_id' => $actor->id,
                'remember_token' => Str::random(60),
            ])->save();

            $this->revokeUserSessions($target);

            $this->audit->log($actor, $target, 'employee_deactivated', $old, [
                'is_active' => false,
                'reason' => filled($reason) ? trim($reason) : null,
            ]);

            return $target->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function reactivateEmployee(User $actor, User $target): User
    {
        if (! $this->canManageTarget($actor, $target)) {
            throw new AuthorizationException('You are not authorized to reactivate this employee.');
        }

        return DB::transaction(function () use ($actor, $target): User {
            $target->forceFill([
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by_user_id' => null,
            ])->save();

            $this->audit->log($actor, $target, 'employee_reactivated', ['is_active' => false], ['is_active' => true]);

            return $target->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function sendPasswordSetupInvite(User $actor, User $target): void
    {
        if (! $this->canManageTarget($actor, $target)) {
            throw new AuthorizationException('You are not authorized to invite this employee.');
        }

        if (! ($target->is_active ?? true)) {
            throw ValidationException::withMessages([
                'is_active' => 'Cannot send login invite to a deactivated employee.',
            ]);
        }

        $this->dispatchPasswordSetupEmail($target);

        $target->forceFill(['invited_at' => now()])->save();

        $this->audit->log($actor, $target, 'employee_invite_sent', [], [
            'email' => $target->email,
        ]);
    }

    protected function dispatchPasswordSetupEmail(User $employee): void
    {
        $targetPanelId = $employee->hasAnyCrmModulePermission() ? 'crm' : 'admin';
        $panel = Filament::getPanel($targetPanelId);
        $broker = $panel->getAuthPasswordBroker();
        $token = Password::broker($broker)->createToken($employee);

        $notification = app(ResetPasswordNotification::class, ['token' => $token]);
        $notification->url = $panel->getResetPasswordUrl($token, $employee);

        $employee->notify($notification);
    }

    protected function revokeUserSessions(User $target): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $target->id)->delete();
        }
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    protected function assertAssignableRole(User $actor, string $role): void
    {
        if (! in_array($role, User::STAFF_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => 'Selected role is not a valid staff employee role.',
            ]);
        }

        if ($role === User::ROLE_SUPER_ADMIN && $actor->role !== User::ROLE_SUPER_ADMIN) {
            throw new AuthorizationException('Only a Super Admin can assign the Super Admin role.');
        }
    }

    /**
     * @return list<string>|null
     */
    protected function resolvePermissionsPayload(array $data): ?array
    {
        if (($data['access_mode'] ?? null) === 'role_default') {
            return null;
        }

        if (! array_key_exists('permissions', $data) || $data['permissions'] === null) {
            return ($data['access_mode'] ?? null) === 'custom' ? [] : null;
        }

        return ModulePermissionRegistry::sanitize((array) $data['permissions']);
    }
}
