<?php

namespace App\Crm\Esign\Filament\Resources\CrmEsignEnvelopes\Pages;

use App\Crm\Esign\Filament\Resources\CrmEsignEnvelopes\CrmEsignEnvelopeResource;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use App\Crm\Transactions\Services\FormGenerationService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class ListCrmEsignEnvelopes extends ListRecords
{
    protected static string $resource = CrmEsignEnvelopeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openFormsWizard')
                ->label('Prepare Form & DigiSign')
                ->icon(Heroicon::Sparkles)
                ->color('primary')
                ->modalWidth('4xl')
                ->modalHeading('SkySlope-Style Form Prep & E-Sign Studio')
                ->modalDescription('Select a Housing365 Form Template (auto-filled from your deal/lease) or upload a PDF directly, add signers, and open the visual DigiSign field studio.')
                ->modalSubmitActionLabel('Create & Open DigiSign Studio')
                ->form([
                    Grid::make(2)->schema([
                        Radio::make('source_mode')
                            ->label('Document Source')
                            ->options([
                                'template' => 'SkySlope Form Template (Auto-Fill)',
                                'upload' => 'Upload PDF Directly',
                                'vault' => 'Existing Private Vault Document',
                            ])
                            ->default('template')
                            ->inline()
                            ->live()
                            ->columnSpanFull(),

                        Select::make('form_template_id')
                            ->label('Form Template')
                            ->options(fn () => CrmFormTemplate::where('is_active', true)->pluck('name', 'id'))
                            ->visible(fn (Get $get) => $get('source_mode') === 'template')
                            ->required(fn (Get $get) => $get('source_mode') === 'template')
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state && ($tpl = CrmFormTemplate::find($state))) {
                                    $set('title', $tpl->name);
                                }
                            }),

                        Select::make('transaction_id')
                            ->label('Link Transaction File (Auto-Fills Form)')
                            ->options(fn () => CrmTransaction::latest()->get()->mapWithKeys(fn ($t) => [$t->id => "{$t->file_number} — {$t->title}"]))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set, FormGenerationService $forms): void {
                                if (! $state || ! ($tx = CrmTransaction::with(['property.owners', 'primaryContact'])->find($state))) {
                                    return;
                                }
                                $ctx = $forms->extractMergeContext($tx);
                                $set('merge_property_address', $ctx['property_address']);
                                $set('merge_landlord_name', $ctx['landlord_name']);
                                $set('merge_tenant_name', $ctx['tenant_name']);
                                $set('merge_deal_value', $ctx['deal_value']);
                                $set('merge_closing_date', $ctx['closing_date']);
                                if ($tx->primaryContact && filled($tx->primaryContact->email)) {
                                    $set('recipients', [[
                                        'contact_id' => $tx->primaryContact->id,
                                        'name' => $tx->primaryContact->full_name,
                                        'email' => $tx->primaryContact->email,
                                        'role_label' => 'Primary Client',
                                        'signing_order' => 1,
                                    ]]);
                                }
                            }),

                        Select::make('lease_id')
                            ->label('Or Link Active Lease (Auto-Fills Rent & Dates)')
                            ->options(fn () => Lease::with('property')->latest()->get()->mapWithKeys(fn ($l) => [$l->id => "{$l->lease_number} — {$l->property?->title}"]))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set, FormGenerationService $forms): void {
                                if (! $state || ! ($lease = Lease::with(['property.owners', 'tenants'])->find($state))) {
                                    return;
                                }
                                $ctx = $forms->extractMergeContext(null, $lease);
                                $set('merge_property_address', $ctx['property_address']);
                                $set('merge_landlord_name', $ctx['landlord_name']);
                                $set('merge_tenant_name', $ctx['tenant_name']);
                                $set('merge_monthly_rent', $ctx['monthly_rent']);
                                $set('merge_security_deposit', $ctx['security_deposit']);
                                $set('merge_start_date', $ctx['start_date']);
                                $set('merge_end_date', $ctx['end_date']);

                                $signers = [];
                                $order = 1;
                                foreach ($lease->tenants as $tenant) {
                                    if (filled($tenant->email)) {
                                        $signers[] = [
                                            'contact_id' => $tenant->id,
                                            'name' => $tenant->full_name,
                                            'email' => $tenant->email,
                                            'role_label' => 'Tenant',
                                            'signing_order' => $order++,
                                        ];
                                    }
                                }
                                if (! empty($signers)) {
                                    $set('recipients', $signers);
                                }
                            }),

                        Select::make('property_id')
                            ->label('Property (Optional)')
                            ->options(fn () => Property::pluck('title', 'id'))
                            ->searchable(),

                        TextInput::make('title')
                            ->label('Envelope / Agreement Title')
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('email_subject')
                            ->label('Custom Outgoing Email Subject (Optional)')
                            ->placeholder('Signature Requested: ...')
                            ->columnSpanFull(),

                        FileUpload::make('uploaded_pdf_path')
                            ->label('Upload PDF Agreement')
                            ->disk('local')
                            ->directory('crm-vault/forms')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(20480)
                            ->visible(fn (Get $get) => $get('source_mode') === 'upload')
                            ->required(fn (Get $get) => $get('source_mode') === 'upload')
                            ->columnSpanFull(),

                        Select::make('source_document_id')
                            ->label('Select Vault Document')
                            ->options(fn () => CrmDocument::pluck('title', 'id'))
                            ->searchable()
                            ->visible(fn (Get $get) => $get('source_mode') === 'vault')
                            ->required(fn (Get $get) => $get('source_mode') === 'vault')
                            ->columnSpanFull(),
                    ]),

                    Grid::make(3)->schema([
                        TextInput::make('merge_property_address')->label('Property Address'),
                        TextInput::make('merge_landlord_name')->label('Landlord / Owner Name'),
                        TextInput::make('merge_tenant_name')->label('Tenant / Client Name'),
                        TextInput::make('merge_monthly_rent')->label('Monthly Rent ($)'),
                        TextInput::make('merge_security_deposit')->label('Security Deposit ($)'),
                        TextInput::make('merge_start_date')->label('Start Date'),
                        TextInput::make('merge_end_date')->label('End Date'),
                        TextInput::make('merge_deal_value')->label('Deal Value ($)'),
                        TextInput::make('merge_closing_date')->label('Closing Date'),
                    ])->visible(fn (Get $get) => $get('source_mode') === 'template'),

                    Select::make('signing_mode')
                        ->label('Signing Workflow Order')
                        ->options([
                            'parallel' => 'Parallel (All recipients receive & sign simultaneously)',
                            'sequential' => 'Sequential (Sign in Order: 1 -> 2 -> 3)',
                        ])
                        ->default('parallel')
                        ->required(),

                    Repeater::make('recipients')
                        ->label('Recipients / Signers')
                        ->schema([
                            Grid::make(4)->schema([
                                Select::make('contact_id')
                                    ->label('CRM Contact')
                                    ->options(fn () => CrmContact::whereNotNull('email')->get()->mapWithKeys(fn ($c) => [$c->id => $c->full_name]))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        if ($state && ($c = CrmContact::find($state))) {
                                            $set('name', $c->full_name);
                                            $set('email', $c->email);
                                            $set('role_label', ucfirst((string) $c->contact_type));
                                        }
                                    }),
                                TextInput::make('name')->required(),
                                TextInput::make('email')->email()->required(),
                                TextInput::make('role_label')->label('Role')->default('Signer')->required(),
                                TextInput::make('signing_order')->numeric()->default(1)->minValue(1),
                            ]),
                        ])
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columnSpanFull(),
                ])
                ->action(function (array $data, FormGenerationService $forms): mixed {
                    $envelope = $forms->createStudioEnvelope([
                        'form_template_id' => $data['source_mode'] === 'template' ? ($data['form_template_id'] ?? null) : null,
                        'uploaded_pdf_path' => $data['source_mode'] === 'upload' ? ($data['uploaded_pdf_path'] ?? null) : null,
                        'source_document_id' => $data['source_mode'] === 'vault' ? ($data['source_document_id'] ?? null) : null,
                        'transaction_id' => $data['transaction_id'] ?? null,
                        'lease_id' => $data['lease_id'] ?? null,
                        'property_id' => $data['property_id'] ?? null,
                        'title' => $data['title'],
                        'email_subject' => $data['email_subject'] ?? null,
                        'signing_mode' => $data['signing_mode'] ?? 'parallel',
                        'recipients' => $data['recipients'] ?? [],
                        'merge_values' => array_filter([
                            'property_address' => $data['merge_property_address'] ?? null,
                            'landlord_name' => $data['merge_landlord_name'] ?? null,
                            'tenant_name' => $data['merge_tenant_name'] ?? null,
                            'monthly_rent' => $data['merge_monthly_rent'] ?? null,
                            'security_deposit' => $data['merge_security_deposit'] ?? null,
                            'start_date' => $data['merge_start_date'] ?? null,
                            'end_date' => $data['merge_end_date'] ?? null,
                            'deal_value' => $data['merge_deal_value'] ?? null,
                            'closing_date' => $data['merge_closing_date'] ?? null,
                        ], fn ($v) => filled($v)),
                    ], auth()->user());

                    return redirect()->route('crm.esign-studio.show', $envelope);
                }),
        ];
    }
}
