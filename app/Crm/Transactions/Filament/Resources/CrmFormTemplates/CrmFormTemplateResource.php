<?php

namespace App\Crm\Transactions\Filament\Resources\CrmFormTemplates;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages\CreateCrmFormTemplate;
use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages\EditCrmFormTemplate;
use App\Crm\Transactions\Filament\Resources\CrmFormTemplates\Pages\ListCrmFormTemplates;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Transactions\Services\FormGenerationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CrmFormTemplateResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.form_templates';
    }
    protected static ?string $model = CrmFormTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentText;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'Forms & PDF Library';

    protected static ?string $modelLabel = 'Library Form / Template';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document Library & Template Setup')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->required()->columnSpan(2),
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->placeholder('e.g. OR-RENTAL-AGMT'),
                    Select::make('category')->options(CrmFormTemplate::categories())->default('leasing')->required(),
                    Select::make('jurisdiction')->options(CrmFormTemplate::jurisdictions())->default('ALL')->required(),
                    Radio::make('source_type')
                        ->label('Library Document Format')
                        ->options(CrmFormTemplate::sourceTypes())
                        ->default(CrmFormTemplate::SOURCE_PDF_LIBRARY)
                        ->live(),
                    Toggle::make('is_favorite')->label('Favorite Form')->inline(false),
                    Toggle::make('is_active')->default(true)->inline(false),
                    Textarea::make('description')->rows(2)->columnSpan(2),

                    FileUpload::make('pdf_path')
                        ->label('Upload Standard Office / Association PDF')
                        ->disk('local')
                        ->directory('crm-vault/library-forms')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(20480)
                        ->visible(fn (Get $get) => $get('source_type') === CrmFormTemplate::SOURCE_PDF_LIBRARY)
                        ->required(fn (Get $get) => $get('source_type') === CrmFormTemplate::SOURCE_PDF_LIBRARY)
                        ->columnSpanFull(),

                    TagsInput::make('merge_fields')
                        ->label('Auto-Fill Tokens')
                        ->placeholder('landlord_name, tenant_name, property_address...')
                        ->visible(fn (Get $get) => $get('source_type') === CrmFormTemplate::SOURCE_HTML_FORM)
                        ->columnSpanFull(),

                    RichEditor::make('body_html')
                        ->label('Smart Form Body (Supports {{token}} placeholders)')
                        ->visible(fn (Get $get) => $get('source_type') === CrmFormTemplate::SOURCE_HTML_FORM)
                        ->required(fn (Get $get) => $get('source_type') === CrmFormTemplate::SOURCE_HTML_FORM)
                        ->columnSpanFull(),
                ]),
            ]),
            Section::make('Default Signer Roles (For Reusable DigiSign Templates)')->schema([
                Repeater::make('signer_roles')
                    ->label('Signer Roles')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('role_label')->label('Role / Group')->required()->placeholder('Tenant / Landlord'),
                            TextInput::make('signing_order')->numeric()->default(1)->minValue(1),
                        ]),
                    ])
                    ->defaultItems(0)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->weight('bold')->searchable(),
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('jurisdiction')->badge()->color('gray'),
                TextColumn::make('source_type')
                    ->label('Format')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === CrmFormTemplate::SOURCE_PDF_LIBRARY ? 'PDF Library' : 'Smart Form')
                    ->color(fn (?string $state): string => $state === CrmFormTemplate::SOURCE_PDF_LIBRARY ? 'info' : 'success'),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmFormTemplate::categories()[$state] ?? ucfirst((string) $state)),
                TextColumn::make('saved_fields_count')
                    ->label('Saved Fields')
                    ->getStateUsing(fn (CrmFormTemplate $record): int => count($record->template_fields ?? $record->default_fields ?? []))
                    ->badge(),
                IconColumn::make('is_favorite')->label('Fav')->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->defaultSort('is_favorite', 'desc')
            ->filters([
                SelectFilter::make('jurisdiction')->options(CrmFormTemplate::jurisdictions()),
                SelectFilter::make('source_type')->options(CrmFormTemplate::sourceTypes()),
                SelectFilter::make('category')->options(CrmFormTemplate::categories()),
            ])
            ->recordActions([
                Action::make('toggleFavorite')
                    ->label(fn (CrmFormTemplate $record) => $record->is_favorite ? 'Unstar' : 'Favorite')
                    ->icon(Heroicon::Star)
                    ->color(fn (CrmFormTemplate $record) => $record->is_favorite ? 'warning' : 'gray')
                    ->action(fn (CrmFormTemplate $record) => $record->update(['is_favorite' => ! $record->is_favorite])),
                Action::make('batchUnits')
                    ->label('Batch Units')
                    ->icon(Heroicon::Printer)
                    ->color('info')
                    ->form([
                        Select::make('unit_ids')
                            ->label('Select Units for Batch Notice / Form Generation')
                            ->multiple()
                            ->options(fn () => CrmUnit::with('property')->get()->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (CrmFormTemplate $record, array $data, FormGenerationService $forms): void {
                        $envelopes = $forms->generateBatchForUnits($record, $data['unit_ids'], [], auth()->user());
                        Notification::make()
                            ->title('Generated ' . count($envelopes) . ' unit envelopes/PDFs in DigiSign')
                            ->success()
                            ->send();
                    }),
                Action::make('useForm')
                    ->label('Use in Studio')
                    ->icon(Heroicon::Sparkles)
                    ->color('primary')
                    ->form([
                        TextInput::make('title')
                            ->required()
                            ->default(fn (CrmFormTemplate $record) => $record->name),
                        Select::make('recipient_ids')
                            ->label('Select Signer Contacts')
                            ->multiple()
                            ->options(fn () => CrmContact::whereNotNull('email')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->full_name} ({$c->email})"]))
                            ->searchable(),
                    ])
                    ->action(function (CrmFormTemplate $record, array $data, FormGenerationService $forms) {
                        $recipients = [];
                        foreach (array_values($data['recipient_ids'] ?? []) as $idx => $cid) {
                            $c = CrmContact::find($cid);
                            if ($c) {
                                $recipients[] = [
                                    'contact_id' => $c->id,
                                    'name' => $c->full_name,
                                    'email' => $c->email,
                                    'role_label' => $record->signer_roles[$idx]['role_label'] ?? ucfirst((string) $c->contact_type),
                                    'signing_order' => $record->signer_roles[$idx]['signing_order'] ?? ($idx + 1),
                                ];
                            }
                        }

                        $envelope = $forms->createStudioEnvelope([
                            'form_template_id' => $record->id,
                            'title' => $data['title'],
                            'recipients' => $recipients,
                        ], auth()->user());

                        return redirect()->route('crm.esign-studio.show', $envelope);
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmFormTemplates::route('/'),
            'create' => CreateCrmFormTemplate::route('/create'),
            'edit' => EditCrmFormTemplate::route('/{record}/edit'),
        ];
    }
}
