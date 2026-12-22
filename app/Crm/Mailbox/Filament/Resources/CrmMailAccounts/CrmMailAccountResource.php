<?php

namespace App\Crm\Mailbox\Filament\Resources\CrmMailAccounts;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages\CreateCrmMailAccount;
use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages\EditCrmMailAccount;
use App\Crm\Mailbox\Filament\Resources\CrmMailAccounts\Pages\ListCrmMailAccounts;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Core\Models\User;
use App\Crm\Mailbox\Services\ImapSyncClient;
use App\Crm\Mailbox\Services\MailboxService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class CrmMailAccountResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.mail_accounts';
    }
    protected static ?string $model = CrmMailAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Cog6Tooth;
    protected static \UnitEnum|string|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Email Accounts (SMTP/IMAP)';

    protected static ?string $modelLabel = 'Mailbox Account';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account Identity & Provider Preset')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->required()->maxLength(120)->placeholder('e.g. Housing365 Leasing Desk'),
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->placeholder('leasing@housing365.com'),
                    Select::make('provider_preset')
                        ->options(CrmMailAccount::presets())
                        ->default(CrmMailAccount::PRESET_CUSTOM)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if (in_array($state, [CrmMailAccount::PRESET_GMAIL, CrmMailAccount::PRESET_GOOGLE_WORKSPACE], true)) {
                                $set('smtp_host', 'smtp.gmail.com');
                                $set('smtp_port', 465);
                                $set('smtp_encryption', 'ssl');
                                $set('imap_host', 'imap.gmail.com');
                                $set('imap_port', 993);
                                $set('imap_encryption', 'ssl');
                            } elseif ($state === CrmMailAccount::PRESET_OUTLOOK) {
                                $set('smtp_host', 'smtp.office365.com');
                                $set('smtp_port', 587);
                                $set('smtp_encryption', 'tls');
                                $set('imap_host', 'outlook.office365.com');
                                $set('imap_port', 993);
                                $set('imap_encryption', 'ssl');
                            }
                        })
                        ->required(),
                    Select::make('user_id')
                        ->label('Assigned Staff Member (Optional)')
                        ->options(fn () => User::whereIn('role', User::STAFF_ROLES)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    Toggle::make('is_default')->label('Default Sending Mailbox')->inline(false),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                    Toggle::make('sync_enabled')->label('Auto-Sync Inbound IMAP')->default(true)->inline(false),
                ]),
                Placeholder::make('app_password_note')
                    ->label('')
                    ->content(new HtmlString('<div style="padding:0.65rem 0.85rem;background:#F0F9FF;border:1px solid #BAE6FD;border-radius:0.6rem;font-size:0.78rem;color:#03234B;"><strong>Gmail / Google Workspace Tip:</strong> Enable 2-Step Verification and generate a 16-character <strong>App Password</strong> for both SMTP and IMAP passwords (no third-party paid OAuth app required). Custom domain mailboxes work identically via your host\'s SSL SMTP/IMAP ports.</div>')),
            ]),

            Section::make('Outbound SMTP Settings')->schema([
                Grid::make(3)->schema([
                    TextInput::make('smtp_host')->placeholder('smtp.gmail.com or mail.housing365.com'),
                    TextInput::make('smtp_port')->numeric()->default(465),
                    Select::make('smtp_encryption')->options(['ssl' => 'SSL (465)', 'tls' => 'STARTTLS (587)', 'none' => 'None'])->default('ssl'),
                    TextInput::make('smtp_username')->placeholder('Full email address'),
                    TextInput::make('smtp_password')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText('Stored encrypted. Leave blank when editing to keep existing password.'),
                ]),
            ]),

            Section::make('Inbound IMAP Sync Settings')->schema([
                Grid::make(3)->schema([
                    TextInput::make('imap_host')->placeholder('imap.gmail.com or mail.housing365.com'),
                    TextInput::make('imap_port')->numeric()->default(993),
                    Select::make('imap_encryption')->options(['ssl' => 'SSL (993)', 'tls' => 'STARTTLS (143)', 'none' => 'None'])->default('ssl'),
                    TextInput::make('imap_username')->placeholder('Full email address'),
                    TextInput::make('imap_password')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->helperText('Stored encrypted. Leave blank when editing to keep existing password.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('provider_preset')
                    ->label('Provider')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmMailAccount::presets()[$state] ?? ucfirst((string) $state)),
                IconColumn::make('is_default')->label('Default')->boolean(),
                IconColumn::make('sync_enabled')->label('IMAP Sync')->boolean(),
                TextColumn::make('last_synced_at')->dateTime('M d, Y h:i A')->placeholder('Never synced'),
                TextColumn::make('last_error')->label('Status')->limit(30)->placeholder('Healthy')->color('danger'),
            ])
            ->recordActions([
                Action::make('testImap')
                    ->label('Test IMAP')
                    ->icon(Heroicon::Signal)
                    ->color('info')
                    ->action(function (CrmMailAccount $record, ImapSyncClient $imap): void {
                        $res = $imap->testConnection($record);
                        $n = Notification::make()->title($res['ok'] ? 'IMAP Connected' : 'IMAP Connection Notice')->body($res['message']);
                        ($res['ok'] ? $n->success() : $n->warning())->send();
                    }),
                Action::make('syncNow')
                    ->label('Sync Now')
                    ->icon(Heroicon::ArrowPath)
                    ->color('success')
                    ->action(function (CrmMailAccount $record, MailboxService $mailbox): void {
                        $res = $mailbox->syncAccount($record);
                        if ($res['error']) {
                            Notification::make()->title('Sync Issue')->body($res['error'])->warning()->send();
                        } else {
                            Notification::make()->title("Synced {$res['synced']} new message(s)")->success()->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmMailAccounts::route('/'),
            'create' => CreateCrmMailAccount::route('/create'),
            'edit' => EditCrmMailAccount::route('/{record}/edit'),
        ];
    }
}
