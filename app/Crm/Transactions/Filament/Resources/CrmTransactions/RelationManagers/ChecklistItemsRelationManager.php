<?php

namespace App\Crm\Transactions\Filament\Resources\CrmTransactions\RelationManagers;

use App\Crm\Transactions\Models\ChecklistTemplateItem;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Transactions\Services\TransactionComplianceService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ChecklistItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'checklistItems';

    protected static ?string $title = 'Compliance Checklist (SkySlope)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->columnSpanFull(),
            Select::make('category')->options(ChecklistTemplateItem::categories())->default('contract')->required(),
            DatePicker::make('due_date'),
            Toggle::make('is_required')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->weight('bold')->searchable(),
                TextColumn::make('category')->badge(),
                IconColumn::make('is_required')->label('Required')->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => TransactionChecklistItem::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        TransactionChecklistItem::STATUS_APPROVED => 'success',
                        TransactionChecklistItem::STATUS_SUBMITTED => 'info',
                        TransactionChecklistItem::STATUS_NEEDS_REVISION => 'danger',
                        TransactionChecklistItem::STATUS_WAIVED => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('documents_count')->label('Docs')->counts('documents')->badge(),
                TextColumn::make('reviewer.name')->label('Reviewed By')->placeholder('—'),
                TextColumn::make('review_comment')->label('Comment')->limit(35)->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('uploadDocument')
                    ->label('Upload Doc')
                    ->icon(Heroicon::ArrowUpTray)
                    ->color('info')
                    ->form([
                        TextInput::make('title')->required()->default(fn (TransactionChecklistItem $record) => $record->title),
                        Select::make('visibility')->options(CrmDocument::visibilities())->default(CrmDocument::VISIBILITY_STAFF_ONLY)->required(),
                        FileUpload::make('file')
                            ->disk('local')
                            ->directory('crm-vault/transactions')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(15360)
                            ->required(),
                    ])
                    ->action(function (TransactionChecklistItem $record, array $data, TransactionComplianceService $service): void {
                        $path = $data['file'];
                        $size = Storage::disk('local')->exists($path) ? Storage::disk('local')->size($path) : 0;
                        $mime = Storage::disk('local')->exists($path) ? (Storage::disk('local')->mimeType($path) ?: 'application/pdf') : 'application/pdf';

                        CrmDocument::create([
                            'documentable_type' => $record->transaction->getMorphClass(),
                            'documentable_id' => $record->transaction_id,
                            'checklist_item_id' => $record->id,
                            'uploaded_by' => auth()->id(),
                            'title' => $data['title'],
                            'category' => $record->category,
                            'disk' => 'local',
                            'file_path' => $path,
                            'original_name' => basename($path),
                            'mime_type' => $mime,
                            'file_size' => $size,
                            'visibility' => $data['visibility'],
                        ]);

                        $service->markItemSubmitted($record, auth()->user());
                        Notification::make()->title('Document uploaded & submitted for broker review')->success()->send();
                    }),
                Action::make('sendEsign')
                    ->label('Send E-Sign')
                    ->icon(Heroicon::PencilSquare)
                    ->color('primary')
                    ->visible(fn (TransactionChecklistItem $record): bool => filled($record->transaction->primaryContact?->email))
                    ->action(function (TransactionChecklistItem $record, ESignatureService $esign): void {
                        $recipient = $record->transaction->primaryContact;
                        $envelope = $esign->sendEnvelope(
                            $record->transaction,
                            $recipient,
                            "{$record->transaction->file_number}: {$record->title}",
                            $record,
                            auth()->user()
                        );
                        Notification::make()->title("E-Sign envelope {$envelope->envelope_number} sent")->success()->send();
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::CheckCircle)
                    ->color('success')
                    ->visible(fn (TransactionChecklistItem $record): bool => auth()->user()?->can('reviewCompliance', $record->transaction) ?? false)
                    ->action(function (TransactionChecklistItem $record, TransactionComplianceService $service): void {
                        Gate::authorize('reviewCompliance', $record->transaction);
                        $service->reviewChecklistItem($record, auth()->user(), TransactionChecklistItem::STATUS_APPROVED);
                        Notification::make()->title('Checklist item approved')->success()->send();
                    }),
                Action::make('requestRevision')
                    ->label('Reject / Revision')
                    ->icon(Heroicon::ExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (TransactionChecklistItem $record): bool => auth()->user()?->can('reviewCompliance', $record->transaction) ?? false)
                    ->form([
                        Textarea::make('review_comment')->label('Revision Reason')->required()->rows(3),
                    ])
                    ->action(function (TransactionChecklistItem $record, array $data, TransactionComplianceService $service): void {
                        Gate::authorize('reviewCompliance', $record->transaction);
                        $service->reviewChecklistItem($record, auth()->user(), TransactionChecklistItem::STATUS_NEEDS_REVISION, $data['review_comment']);
                        Notification::make()->title('Revision requested')->warning()->send();
                    }),
            ]);
    }
}
