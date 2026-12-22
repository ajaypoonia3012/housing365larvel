<?php

namespace App\Crm\Filament\Resources\StaffUsers;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Filament\Resources\StaffUsers\Pages\CreateStaffUser;
use App\Crm\Filament\Resources\StaffUsers\Pages\EditStaffUser;
use App\Crm\Filament\Resources\StaffUsers\Pages\ListStaffUsers;
use App\Core\Models\User;
use App\Core\Access\StaffAccessService;
use App\Core\Access\ModulePermissionRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StaffUserResource extends Resource
{
    use ChecksResourcePermission;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff-users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;
    protected static \UnitEnum|string|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Employees & Access';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employees & Access';

    protected static ?int $navigationSort = 1;

    public const PERMISSION_GROUP_FIELDS = [
        'perm_crm_pipeline' => ModulePermissionRegistry::GROUP_CRM_PIPELINE,
        'perm_crm_operations' => ModulePermissionRegistry::GROUP_CRM_OPERATIONS,
        'perm_crm_accounting' => ModulePermissionRegistry::GROUP_CRM_ACCOUNTING,
        'perm_crm_transactions' => ModulePermissionRegistry::GROUP_CRM_TRANSACTIONS,
        'perm_crm_administration' => ModulePermissionRegistry::GROUP_CRM_ADMINISTRATION,
        'perm_cms_admin' => ModulePermissionRegistry::GROUP_CMS_ADMIN,
    ];

    protected static function requiredModulePermission(): string
    {
        return 'crm.staff_access';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('role', User::STAFF_ROLES);
    }

    public static function canView(Model $record): bool
    {
        return static::hasRequiredModulePermission()
            && $record instanceof User
            && $record->isStaff();
    }

    public static function canEdit(Model $record): bool
    {
        $actor = auth()->user();

        return $actor instanceof User
            && static::hasRequiredModulePermission()
            && $record instanceof User
            && app(StaffAccessService::class)->canManageTarget($actor, $record);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * Split a flat list of permission keys into the grouped CheckboxList fields.
     *
     * @param  list<string>  $permissions
     * @return array<string, list<string>>
     */
    public static function fillPermissionGroupFields(array $permissions): array
    {
        $clean = ModulePermissionRegistry::sanitize($permissions);
        $result = [];

        foreach (self::PERMISSION_GROUP_FIELDS as $field => $group) {
            $groupKeys = array_keys(ModulePermissionRegistry::optionsForGroup($group));
            $result[$field] = array_values(array_intersect($clean, $groupKeys));
        }

        return $result;
    }

    /**
     * Merge all grouped CheckboxList fields back into a single sanitized list.
     *
     * @return list<string>
     */
    public static function extractPermissionsFromData(array $data): array
    {
        $merged = [];
        foreach (array_keys(self::PERMISSION_GROUP_FIELDS) as $field) {
            foreach ((array) ($data[$field] ?? []) as $key) {
                $merged[] = $key;
            }
        }

        return ModulePermissionRegistry::sanitize($merged);
    }

    protected static function applyRoleDefaultsToForm(Set $set, string $role): void
    {
        $grouped = self::fillPermissionGroupFields(
            ModulePermissionRegistry::defaultPermissionsForRole($role)
        );

        foreach ($grouped as $field => $keys) {
            $set($field, $keys);
        }
    }

    public static function form(Schema $schema): Schema
    {
        $defaultAgentGrouped = self::fillPermissionGroupFields(
            ModulePermissionRegistry::defaultPermissionsForRole(User::ROLE_AGENT)
        );

        return $schema->components([
            Section::make('Employee Profile & Role')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(table: User::class, column: 'email', ignoreRecord: true),
                    TextInput::make('phone')
                        ->tel()
                        ->maxLength(50),
                    Select::make('role')
                        ->label('Staff Role')
                        ->options(function (?User $record): array {
                            $actor = auth()->user();
                            $roles = $actor instanceof User
                                ? app(StaffAccessService::class)->assignableRolesFor($actor)
                                : User::staffRoles();

                            if ($record && $record->role === User::ROLE_SUPER_ADMIN) {
                                $roles[User::ROLE_SUPER_ADMIN] = User::roles()[User::ROLE_SUPER_ADMIN];
                            }

                            return $roles;
                        })
                        ->default(User::ROLE_AGENT)
                        ->required()
                        ->live()
                        ->disabled(fn (?User $record): bool => $record !== null
                            && $record->id === auth()->id()
                            && $record->role === User::ROLE_SUPER_ADMIN)
                        ->dehydrated()
                        ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                            if ($state && ($get('access_mode') ?? 'role_default') === 'role_default') {
                                self::applyRoleDefaultsToForm($set, $state);
                            }
                        }),
                    Toggle::make('is_active')
                        ->label('Active Account')
                        ->default(true)
                        ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                        ->dehydrated()
                        ->helperText('Turn off to immediately revoke CRM & CMS Admin access without deleting audit history.'),
                ]),
            ]),

            Section::make('Login & Password Setup')->schema([
                Grid::make(2)->schema([
                    Toggle::make('send_invite')
                        ->label('Send password setup invite email')
                        ->default(true)
                        ->visibleOn('create')
                        ->helperText('Emails a secure link so the employee sets their own password.'),
                    TextInput::make('password')
                        ->label(fn (?User $record): string => $record ? 'Set New Password (Optional)' : 'Temporary Password (Optional)')
                        ->password()
                        ->revealable()
                        ->minLength(8)
                        ->maxLength(255)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText('Leave blank on create when sending an invite email; fill to set a password directly.'),
                ]),
            ]),

            Section::make('Feature & Module Access Control')
                ->description('Choose a role preset or customize exact CRM and CMS Website Admin modules for this employee.')
                ->schema([
                    Radio::make('access_mode')
                        ->label('Access Mode')
                        ->options([
                            'role_default' => 'Role Default Preset — automatically uses the standard permissions for the selected Staff Role',
                            'custom' => 'Custom Access — explicitly pick which CRM & CMS Admin features this employee can use',
                        ])
                        ->default('role_default')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                            if ($state === 'role_default') {
                                self::applyRoleDefaultsToForm($set, (string) ($get('role') ?: User::ROLE_AGENT));
                            }
                        }),

                    Actions::make([
                        Action::make('loadRoleDefaults')
                            ->label('Load Selected Role Defaults into Checkboxes')
                            ->icon(Heroicon::ArrowPath)
                            ->color('gray')
                            ->visible(fn (Get $get): bool => ($get('access_mode') ?? 'role_default') === 'custom')
                            ->action(function (Get $get, Set $set): void {
                                self::applyRoleDefaultsToForm($set, (string) ($get('role') ?: User::ROLE_AGENT));
                            }),
                    ]),

                    ...collect(self::PERMISSION_GROUP_FIELDS)
                        ->map(function (string $group, string $field) use ($defaultAgentGrouped): Section {
                            return Section::make($group)
                                ->compact()
                                ->collapsible()
                                ->schema([
                                    CheckboxList::make($field)
                                        ->hiddenLabel()
                                        ->options(ModulePermissionRegistry::optionsForGroup($group))
                                        ->descriptions(ModulePermissionRegistry::descriptionsForGroup($group))
                                        ->columns(2)
                                        ->bulkToggleable()
                                        ->default($defaultAgentGrouped[$field] ?? [])
                                        ->disabled(fn (Get $get): bool => ($get('access_mode') ?? 'role_default') !== 'custom'
                                            || ($get('role') ?? null) === User::ROLE_SUPER_ADMIN),
                                ]);
                        })
                        ->values()
                        ->all(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => User::roles()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        User::ROLE_SUPER_ADMIN => 'danger',
                        User::ROLE_BROKER => 'primary',
                        User::ROLE_PROPERTY_MANAGER => 'info',
                        User::ROLE_ACCOUNTANT => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('access_scope')
                    ->label('Module Access')
                    ->badge()
                    ->getStateUsing(function (User $record): string {
                        if ($record->role === User::ROLE_SUPER_ADMIN) {
                            return 'Full System Access';
                        }

                        if ($record->permissions === null) {
                            return 'Role Default (' . count($record->effectivePermissions()) . ')';
                        }

                        return 'Custom (' . count($record->effectivePermissions()) . ' modules)';
                    })
                    ->color(fn (User $record): string => $record->permissions === null ? 'gray' : 'info'),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Deactivated')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                TextColumn::make('last_login_at')
                    ->label('Last Login')
                    ->dateTime('M d, Y H:i')
                    ->placeholder('Never'),
                TextColumn::make('invited_at')
                    ->label('Invited')
                    ->dateTime('M d, Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(User::staffRoles()),
                TernaryFilter::make('is_active')
                    ->label('Account Status')
                    ->trueLabel('Active Employees')
                    ->falseLabel('Deactivated Employees'),
            ])
            ->actions([
                EditAction::make(),
                Action::make('sendInvite')
                    ->label('Send Invite')
                    ->icon(Heroicon::Envelope)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(function (User $record): bool {
                        $actor = auth()->user();

                        return $actor instanceof User
                            && ($record->is_active ?? true)
                            && app(StaffAccessService::class)->canManageTarget($actor, $record);
                    })
                    ->action(function (User $record, StaffAccessService $service): void {
                        $service->sendPasswordSetupInvite(auth()->user(), $record);
                        Notification::make()->title("Password setup invite sent to {$record->email}")->success()->send();
                    }),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon(Heroicon::NoSymbol)
                    ->color('danger')
                    ->form([
                        Textarea::make('reason')
                            ->label('Offboarding Reason (Audit Log)')
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Deactivate Employee Account')
                    ->modalDescription('This immediately signs the employee out and revokes access to CRM and CMS Admin while preserving all historical audit trails.')
                    ->visible(function (User $record): bool {
                        $actor = auth()->user();

                        return $actor instanceof User
                            && ($record->is_active ?? true)
                            && $record->id !== $actor->id
                            && app(StaffAccessService::class)->canManageTarget($actor, $record);
                    })
                    ->action(function (User $record, array $data, StaffAccessService $service): void {
                        $service->deactivateEmployee(auth()->user(), $record, $data['reason'] ?? null);
                        Notification::make()->title("{$record->name} has been deactivated")->warning()->send();
                    }),
                Action::make('reactivate')
                    ->label('Reactivate')
                    ->icon(Heroicon::CheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(function (User $record): bool {
                        $actor = auth()->user();

                        return $actor instanceof User
                            && ! ($record->is_active ?? true)
                            && app(StaffAccessService::class)->canManageTarget($actor, $record);
                    })
                    ->action(function (User $record, StaffAccessService $service): void {
                        $service->reactivateEmployee(auth()->user(), $record);
                        Notification::make()->title("{$record->name} reactivated")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffUsers::route('/'),
            'create' => CreateStaffUser::route('/create'),
            'edit' => EditStaffUser::route('/{record}/edit'),
        ];
    }
}
