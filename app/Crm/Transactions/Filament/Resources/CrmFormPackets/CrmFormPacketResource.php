<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormPackets;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\CrmFormPackets\Pages\CreateCrmFormPacket;
use App\Crm\Transactions\Filament\Resources\CrmFormPackets\Pages\EditCrmFormPacket;
use App\Crm\Transactions\Filament\Resources\CrmFormPackets\Pages\ListCrmFormPackets;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmFormPacket;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Transactions\Services\FormGenerationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CrmFormPacketResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.form_packets';
    }
    protected static ?string $model = CrmFormPacket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Square3Stack3d;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Form Packets';

    protected static ?string $modelLabel = 'Form Packet';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Form Packet Bundle')->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->required(),
                    Select::make('category')->options(CrmFormTemplate::categories())->default('leasing')->required(),
                    Select::make('templates')
                        ->label('Included Forms / Library PDFs')
                        ->relationship('templates', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->required()
                        ->columnSpanFull(),
                    Textarea::make('description')->rows(2)->columnSpanFull(),
                    Toggle::make('is_active')->default(true),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('category')->badge(),
                TextColumn::make('templates_count')->counts('templates')->label('Forms')->badge(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                Action::make('launchPacket')
                    ->label('Launch Packet')
                    ->icon(Heroicon::RocketLaunch)
                    ->color('primary')
                    ->form([
                        Select::make('lease_id')
                            ->label('Link Active Lease (Optional)')
                            ->options(fn () => Lease::with('property')->get()->mapWithKeys(fn ($l) => [$l->id => "{$l->lease_number} — {$l->property?->title}"]))
                            ->searchable(),
                        Select::make('recipient_ids')
                            ->label('Signer Contacts')
                            ->multiple()
                            ->options(fn () => CrmContact::whereNotNull('email')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->full_name} ({$c->email})"]))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (CrmFormPacket $record, array $data, FormGenerationService $forms) {
                        $recipients = [];
                        foreach (array_values($data['recipient_ids'] ?? []) as $idx => $cid) {
                            if ($c = CrmContact::find($cid)) {
                                $recipients[] = [
                                    'contact_id' => $c->id,
                                    'name' => $c->full_name,
                                    'email' => $c->email,
                                    'role_label' => ucfirst((string) $c->contact_type),
                                    'signing_order' => $idx + 1,
                                ];
                            }
                        }

                        $envelopes = $forms->createFromPacket($record, [
                            'lease_id' => $data['lease_id'] ?? null,
                            'recipients' => $recipients,
                        ], auth()->user());

                        Notification::make()
                            ->title('Created ' . count($envelopes) . ' draft envelopes from packet')
                            ->success()
                            ->send();

                        if (! empty($envelopes[0])) {
                            return redirect()->route('crm.esign-studio.show', $envelopes[0]);
                        }
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmFormPackets::route('/'),
            'create' => CreateCrmFormPacket::route('/create'),
            'edit' => EditCrmFormPacket::route('/{record}/edit'),
        ];
    }
}
