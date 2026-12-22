<?php

namespace App\Crm\Contacts\Filament\Resources\CrmContacts;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Contacts\Filament\Resources\CrmContacts\Pages\CreateCrmContact;
use App\Crm\Contacts\Filament\Resources\CrmContacts\Pages\EditCrmContact;
use App\Crm\Contacts\Filament\Resources\CrmContacts\Pages\ListCrmContacts;
use App\Crm\Filament\Resources\Shared\ActivitiesRelationManager;
use App\Crm\Filament\Resources\Shared\MailThreadsRelationManager;
use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\User;
use App\Crm\Contacts\Services\PortalInviteService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CrmContactResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.contacts';
    }
    protected static ?string $model = CrmContact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;
    protected static \UnitEnum|string|null $navigationGroup = 'Pipeline & Comms';

    protected static ?string $navigationLabel = 'Contacts Directory';

    protected static ?string $modelLabel = 'Contact';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact Identity')->schema([
                Grid::make(3)->schema([
                    Select::make('contact_type')
                        ->options(CrmContact::contactTypes())
                        ->required()
                        ->default(CrmContact::TYPE_TENANT),
                    TextInput::make('first_name')->required()->maxLength(100),
                    TextInput::make('last_name')->maxLength(100),
                    TextInput::make('company_name')->maxLength(150),
                    TextInput::make('email')->email()->maxLength(255),
                    TextInput::make('phone')->tel()->maxLength(50),
                    TextInput::make('secondary_phone')->tel()->maxLength(50),
                    Select::make('preferred_channel')
                        ->options([
                            'email' => 'Email',
                            'phone' => 'Phone',
                            'sms' => 'SMS',
                            'portal' => 'Portal',
                        ])
                        ->default('email'),
                    Select::make('assigned_to')
                        ->label('Assigned Staff / Agent')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                ]),
            ]),
            Section::make('Address & Portal Account')->schema([
                Grid::make(3)->schema([
                    TextInput::make('address')->columnSpan(2),
                    TextInput::make('city'),
                    TextInput::make('state')->label('Province / State'),
                    TextInput::make('postal_code'),
                    TextInput::make('country')->default('CA'),
                    Select::make('user_id')
                        ->label('Linked Portal / Login User')
                        ->relationship('user', 'email')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TagsInput::make('tags')->columnSpan(2),
                    Textarea::make('notes')->rows(3)->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['leases', 'ownedProperties']))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(['first_name', 'last_name', 'company_name', 'email'])
                    ->weight('bold')
                    ->description(fn (CrmContact $record): string => $record->email ?? $record->phone ?? ''),
                TextColumn::make('contact_type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmContact::contactTypes()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmContact::TYPE_OWNER => 'info',
                        CrmContact::TYPE_TENANT => 'success',
                        CrmContact::TYPE_VENDOR => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('phone')->toggleable(),
                TextColumn::make('city')->sortable()->toggleable(),
                TextColumn::make('leases_count')->label('Leases')->badge()->color('info'),
                TextColumn::make('owned_properties_count')->label('Properties')->badge()->color('gray')->toggleable(),
                TextColumn::make('assignee.name')->label('Owner / Agent')->placeholder('Unassigned'),
                TextColumn::make('portal_status')
                    ->label('Portal')
                    ->badge()
                    ->getStateUsing(fn (CrmContact $record): string => $record->user_id ? 'Active' : ($record->portal_invite_token ? 'Invited' : 'Not Linked'))
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Invited' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->date('M d, Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('contact_type')->options(CrmContact::contactTypes()),
            ])
            ->recordActions([
                Action::make('inviteToPortal')
                    ->label('Invite to Portal')
                    ->icon(Heroicon::PaperAirplane)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (CrmContact $record): bool => filled($record->email)
                        && in_array($record->contact_type, [CrmContact::TYPE_OWNER, CrmContact::TYPE_TENANT], true))
                    ->action(function (CrmContact $record, PortalInviteService $service): void {
                        $service->sendInvite($record, auth()->user());
                        Notification::make()
                            ->title("Portal invite sent to {$record->email}")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MailThreadsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmContacts::route('/'),
            'create' => CreateCrmContact::route('/create'),
            'edit' => EditCrmContact::route('/{record}/edit'),
        ];
    }
}
