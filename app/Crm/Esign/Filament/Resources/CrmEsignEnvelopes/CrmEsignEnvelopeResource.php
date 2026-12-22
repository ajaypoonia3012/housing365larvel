<?php

namespace App\Crm\Esign\Filament\Resources\CrmEsignEnvelopes;

use App\Core\Access\ChecksResourcePermission;
use App\Crm\Esign\Filament\Resources\CrmEsignEnvelopes\Pages\ListCrmEsignEnvelopes;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Esign\Services\ESignatureService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CrmEsignEnvelopeResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'crm.esign';
    }
    protected static ?string $model = CrmEsignEnvelope::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PencilSquare;
    protected static \UnitEnum|string|null $navigationGroup = 'Transactions & Vault';

    protected static ?string $navigationLabel = 'E-Sign Envelopes';

    protected static ?string $modelLabel = 'E-Sign Envelope';

    protected static ?int $navigationSort = 4;

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['recipients', 'recipient']))
            ->columns([
                TextColumn::make('envelope_number')->searchable()->weight('bold'),
                TextColumn::make('title')->searchable()->limit(28),
                TextColumn::make('recipients_summary')
                    ->label('Signers & Order')
                    ->getStateUsing(fn (CrmEsignEnvelope $record): string => $record->recipients->isNotEmpty()
                        ? $record->recipients->map(fn ($r) => "#{$r->signing_order} {$r->name} (" . ucfirst($r->status) . ')')->implode(' | ')
                        : "{$record->recipient_name} ({$record->recipient_email})")
                    ->wrap(),
                TextColumn::make('signing_mode')->badge()->label('Order Mode'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmEsignEnvelope::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmEsignEnvelope::STATUS_COMPLETED => 'success',
                        CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED => 'danger',
                        CrmEsignEnvelope::STATUS_VIEWED => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('sent_at')->dateTime('M d, Y h:i A')->placeholder('—'),
                TextColumn::make('completed_at')->dateTime('M d, Y h:i A')->placeholder('Pending'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(CrmEsignEnvelope::statuses()),
            ])
            ->recordActions([
                Action::make('openStudio')
                    ->label('DigiSign Studio')
                    ->icon(Heroicon::WrenchScrewdriver)
                    ->color('primary')
                    ->visible(fn (CrmEsignEnvelope $record): bool => in_array($record->status, [CrmEsignEnvelope::STATUS_DRAFT, CrmEsignEnvelope::STATUS_SENT, CrmEsignEnvelope::STATUS_VIEWED], true))
                    ->url(fn (CrmEsignEnvelope $record): string => route('crm.esign-studio.show', $record)),
                Action::make('shareLinks')
                    ->label('Share Links')
                    ->icon(Heroicon::Link)
                    ->color('info')
                    ->visible(fn (CrmEsignEnvelope $record): bool => $record->status !== CrmEsignEnvelope::STATUS_VOIDED)
                    ->modalHeading(fn (CrmEsignEnvelope $record) => "Signing Links — {$record->envelope_number}")
                    ->modalContent(fn (CrmEsignEnvelope $record) => view('filament.crm.esign-links-modal', ['envelope' => $record->load('recipients')]))
                    ->modalSubmitAction(false),
                Action::make('viewSignedDoc')
                    ->label('View Signed Doc')
                    ->icon(Heroicon::Eye)
                    ->color('info')
                    ->visible(fn (CrmEsignEnvelope $record): bool => $record->status === CrmEsignEnvelope::STATUS_COMPLETED)
                    ->url(fn (CrmEsignEnvelope $record): string => route('esign.sign.show', $record->signing_token))
                    ->openUrlInNewTab(),
                Action::make('downloadSignedPdf')
                    ->label('Signed PDF')
                    ->icon(Heroicon::ArrowDownTray)
                    ->color('success')
                    ->visible(fn (CrmEsignEnvelope $record): bool => $record->status === CrmEsignEnvelope::STATUS_COMPLETED && filled($record->source_document_id))
                    ->url(fn (CrmEsignEnvelope $record): string => route('esign.sign.show', $record->signing_token) . '?download=signed')
                    ->openUrlInNewTab(),
                Action::make('downloadCertificate')
                    ->label('Certificate PDF')
                    ->icon(Heroicon::DocumentCheck)
                    ->color('success')
                    ->visible(fn (CrmEsignEnvelope $record): bool => $record->status === CrmEsignEnvelope::STATUS_COMPLETED)
                    ->url(fn (CrmEsignEnvelope $record): string => route('esign.sign.certificate', $record->signing_token))
                    ->openUrlInNewTab(),
                Action::make('resend')
                    ->label('Resend')
                    ->icon(Heroicon::PaperAirplane)
                    ->color('info')
                    ->visible(fn (CrmEsignEnvelope $record): bool => in_array($record->status, [CrmEsignEnvelope::STATUS_SENT, CrmEsignEnvelope::STATUS_VIEWED], true))
                    ->action(function (CrmEsignEnvelope $record, ESignatureService $esign): void {
                        $esign->resendEnvelope($record, auth()->user());
                        Notification::make()->title("Signing email resent to {$record->recipient_email}")->success()->send();
                    }),
                Action::make('void')
                    ->label('Void')
                    ->icon(Heroicon::XCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CrmEsignEnvelope $record): bool => in_array($record->status, [CrmEsignEnvelope::STATUS_SENT, CrmEsignEnvelope::STATUS_VIEWED], true)
                        && ((auth()->user()?->isPropertyManagerOrAdmin() ?? false) || (int) $record->created_by === (int) auth()->id()))
                    ->action(function (CrmEsignEnvelope $record, ESignatureService $esign): void {
                        if (! (auth()->user()?->isPropertyManagerOrAdmin() ?? false) && (int) $record->created_by !== (int) auth()->id()) {
                            abort(403, 'Not authorized to void this envelope.');
                        }
                        $esign->voidEnvelope($record, auth()->user());
                        Notification::make()->title('Envelope voided')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmEsignEnvelopes::route('/'),
        ];
    }
}
