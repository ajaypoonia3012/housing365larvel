<?php

namespace App\Core\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Crm\Contacts\Models\CrmContact;
use App\Core\Audit\CrmAuditService;
use App\Core\Access\ModulePermissionRegistry;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_BROKER = 'broker';
    public const ROLE_AGENT = 'agent';
    public const ROLE_PROPERTY_MANAGER = 'property_manager';
    public const ROLE_ACCOUNTANT = 'accountant';
    public const ROLE_OWNER = 'owner';
    public const ROLE_TENANT = 'tenant';
    public const ROLE_VENDOR = 'vendor';

    public const STAFF_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_BROKER,
        self::ROLE_AGENT,
        self::ROLE_PROPERTY_MANAGER,
        self::ROLE_ACCOUNTANT,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if (! $user->isDirty(['role', 'is_active', 'permissions'])) {
                return;
            }

            try {
                if (! Schema::hasTable('crm_audit_logs')) {
                    return;
                }

                $old = [];
                $new = [];
                foreach (['role', 'is_active', 'permissions'] as $attr) {
                    if ($user->isDirty($attr)) {
                        $old[$attr] = $user->getOriginal($attr);
                        $new[$attr] = $user->getAttribute($attr);
                    }
                }

                app(CrmAuditService::class)->log(auth()->user(), $user, 'user_role_or_access_updated', $old, $new);
            } catch (\Throwable) {
                // Keep auth/user updates resilient if audit table is unavailable.
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public static function roles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_BROKER => 'Managing Broker',
            self::ROLE_AGENT => 'Leasing / Sales Agent',
            self::ROLE_PROPERTY_MANAGER => 'Property Manager',
            self::ROLE_ACCOUNTANT => 'Trust Accountant',
            self::ROLE_OWNER => 'Property Owner',
            self::ROLE_TENANT => 'Tenant / Resident',
            self::ROLE_VENDOR => 'Maintenance Vendor',
        ];
    }

    public static function staffRoles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_BROKER => 'Managing Broker',
            self::ROLE_AGENT => 'Leasing / Sales Agent',
            self::ROLE_PROPERTY_MANAGER => 'Property Manager',
            self::ROLE_ACCOUNTANT => 'Trust Accountant',
        ];
    }

    public function contact(): HasOne
    {
        return $this->hasOne(CrmContact::class, 'user_id');
    }

    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by_user_id');
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function isBrokerOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_BROKER], true);
    }

    public function isPropertyManagerOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_BROKER, self::ROLE_PROPERTY_MANAGER], true);
    }

    public function isAccountantOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_BROKER, self::ROLE_ACCOUNTANT], true);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isTenant(): bool
    {
        return $this->role === self::ROLE_TENANT;
    }

    /**
     * Resolve effective module permission keys for this user.
     *
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        if (! ($this->is_active ?? true) || ! $this->isStaff()) {
            return [];
        }

        if ($this->role === self::ROLE_SUPER_ADMIN) {
            return ModulePermissionRegistry::allKeys();
        }

        if ($this->permissions === null) {
            return ModulePermissionRegistry::defaultPermissionsForRole((string) $this->role);
        }

        return ModulePermissionRegistry::sanitize((array) $this->permissions);
    }

    public function hasModulePermission(string $permission): bool
    {
        if (! ($this->is_active ?? true) || ! $this->isStaff()) {
            return false;
        }

        if ($this->role === self::ROLE_SUPER_ADMIN) {
            return true;
        }

        return in_array($permission, $this->effectivePermissions(), true);
    }

    public function hasAnyCrmModulePermission(): bool
    {
        if (! ($this->is_active ?? true) || ! $this->isStaff()) {
            return false;
        }

        if ($this->role === self::ROLE_SUPER_ADMIN) {
            return true;
        }

        $effective = $this->effectivePermissions();

        return ! empty(array_intersect($effective, ModulePermissionRegistry::crmKeys()));
    }

    public function hasAnyAdminModulePermission(): bool
    {
        if (! ($this->is_active ?? true) || ! $this->isStaff()) {
            return false;
        }

        if ($this->role === self::ROLE_SUPER_ADMIN) {
            return true;
        }

        $effective = $this->effectivePermissions();

        return ! empty(array_intersect($effective, ModulePermissionRegistry::adminKeys()));
    }

    /**
     * Determine whether the user can access a specific Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! ($this->is_active ?? true)) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyAdminModulePermission(),
            'crm' => $this->hasAnyCrmModulePermission(),
            'portal' => in_array($this->role, [self::ROLE_OWNER, self::ROLE_TENANT, self::ROLE_SUPER_ADMIN], true),
            default => false,
        };
    }
}
