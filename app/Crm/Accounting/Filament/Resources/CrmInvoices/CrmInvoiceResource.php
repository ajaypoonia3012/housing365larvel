<?php

namespace App\Crm\Accounting\Filament\Resources\CrmInvoices;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages\CreateCrmInvoice;
use App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages\EditCrmInvoice;
use App\Crm\Accounting\Filament\Resources\CrmInvoices\Pages\ListCrmInvoices;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Services\AccountingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CrmInvoiceResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.invoices';
    }
    protected static ?string $model = CrmInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ReceiptPercent;
    protected static \UnitEnum|string|null $navigationGroup = 'Accounting';

    protected static ?string $navigationLabel = 'Invoices & Rent Roll';

    protected static ?string $modelLabel = 'Invoice';

    protected static ?int $navigationSort = 1;

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Invoice Details')->schema([
                Grid::make(3)->schema([
                    TextInput::make('invoice_number')
                        ->default(fn () => 'INV-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)))
                        ->required()
                        ->unique(ignoreRecord: true),
                    Select::make('direction')
                        ->options([
                            CrmInvoice::DIRECTION_RECEIVABLE => 'Receivable (Tenant / Client)',
                            CrmInvoice::DIRECTION_PAYABLE => 'Payable (Vendor / Expense)',
                        ])
                        ->default(CrmInvoice::DIRECTION_RECEIVABLE)
                        ->required(),
                    Select::make('category')->options(CrmInvoice::categories())->default('rent')->required(),
                    Select::make('property_id')
                        ->relationship('property', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('unit_id')
                        ->label('Unit (Optional)')
                        ->options(fn (Get $get) => CrmUnit::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->with('property')
                            ->get()
                            ->mapWithKeys(fn (CrmUnit $u) => [$u->id => $u->display_label]))
                        ->searchable()
                        ->nullable(),
                    Select::make('lease_id')
                        ->label('Lease (Optional)')
                        ->options(fn (Get $get) => Lease::when($get('property_id'), fn ($q, $pid) => $q->where('property_id', $pid))
                            ->pluck('lease_number', 'id'))
                        ->searchable()
                        ->nullable(),
                    Select::make('contact_id')
                        ->label('Bill To / Payee Contact')
                        ->relationship('contact', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('description')->required()->columnSpan(2),
                    Select::make('status')->options(CrmInvoice::statuses())->default(CrmInvoice::STATUS_OPEN)->required(),
                    DatePicker::make('issue_date')->default(now())->required(),
                    DatePicker::make('due_date')->default(now()->addDays(7))->required(),
                    TextInput::make('subtotal')->numeric()->prefix('$')->required(),
                    TextInput::make('tax_amount')->numeric()->prefix('$')->default(0),
                    TextInput::make('total_amount')->numeric()->prefix('$')->required(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['contact', 'property']))
            ->columns([
                TextColumn::make('invoice_number')->searchable()->weight('bold'),
                TextColumn::make('contact.full_name')->label('Contact')->searchable(['first_name', 'last_name']),
                TextColumn::make('property.title')->label('Property')->limit(24),
                TextColumn::make('category')->badge(),
                TextColumn::make('total_amount')->money('USD')->sortable(),
                TextColumn::make('amount_paid')->money('USD'),
                TextColumn::make('due_date')->date('M d, Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmInvoice::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmInvoice::STATUS_PAID => 'success',
                        CrmInvoice::STATUS_PARTIAL => 'warning',
                        CrmInvoice::STATUS_OVERDUE => 'danger',
                        CrmInvoice::STATUS_VOID => 'gray',
                        default => 'info',
                    }),
            ])
            ->defaultSort('due_date', 'desc')
            ->filters([
                SelectFilter::make('status')->options(CrmInvoice::statuses()),
                SelectFilter::make('direction')->options([
                    CrmInvoice::DIRECTION_RECEIVABLE => 'Receivable',
                    CrmInvoice::DIRECTION_PAYABLE => 'Payable',
                ]),
            ])
            ->recordActions([
                Action::make('recordPayment')
                    ->label('Record Payment')
                    ->icon(Heroicon::Banknotes)
                    ->color('success')
                    ->visible(fn (CrmInvoice $record): bool => static::canViewAny() && in_array($record->status, [
                        CrmInvoice::STATUS_OPEN,
                        CrmInvoice::STATUS_PARTIAL,
                        CrmInvoice::STATUS_OVERDUE,
                    ], true))
                    ->form([
                        TextInput::make('amount')
                            ->numeric()
                            ->prefix('$')
                            ->default(fn (CrmInvoice $record) => $record->balance_due)
                            ->required(),
                        Select::make('payment_method')
                            ->options(CrmPayment::paymentMethods())
                            ->default('e_transfer')
                            ->required(),
                        TextInput::make('reference_number')->label('Reference / Confirmation #'),
                        DateTimePicker::make('paid_at')->default(now())->required(),
                        Textarea::make('notes')->rows(2),
                    ])
                    ->action(function (CrmInvoice $record, array $data, AccountingService $accounting): void {
                        if (! static::canViewAny()) {
                            abort(403, 'Accounting permissions required.');
                        }
                        $payment = $accounting->recordPayment($record, $data, auth()->user());
                        Notification::make()->title("Payment {$payment->payment_number} recorded")->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmInvoices::route('/'),
            'create' => CreateCrmInvoice::route('/create'),
            'edit' => EditCrmInvoice::route('/{record}/edit'),
        ];
    }
}
