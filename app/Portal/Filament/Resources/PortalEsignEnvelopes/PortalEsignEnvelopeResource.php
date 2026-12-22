<?php

namespace App\Portal\Filament\Resources\PortalEsignEnvelopes;

use App\Portal\Filament\Resources\PortalEsignEnvelopes\Pages\ListPortalEsignEnvelopes;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PortalEsignEnvelopeResource extends Resource
{
    protected static ?string $model = CrmEsignEnvelope::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PencilSquare;

    protected static ?string $navigationLabel = 'E-Signatures';

    protected static ?string $modelLabel = 'E-Sign Document';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $contact = $user?->contact;
        if (! $user || ! $contact) {
            return null;
        }

        $count = static::getEloquentQuery()
            ->whereIn('status', [CrmEsignEnvelope::STATUS_SENT, CrmEsignEnvelope::STATUS_VIEWED])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $contact = $user?->contact;

        if (! $user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        if ($user->isBrokerOrAdmin()) {
            return parent::getEloquentQuery()->with(['recipients']);
        }

        if (! $contact) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->with(['recipients'])
            ->where(function (Builder $q) use ($contact): void {
                $q->where('recipient_contact_id', $contact->id)
                    ->orWhereHas('recipients', fn (Builder $rq) => $rq->where('contact_id', $contact->id));
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('envelope_number')->weight('bold'),
                TextColumn::make('title'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CrmEsignEnvelope::statuses()[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state): string => match ($state) {
                        CrmEsignEnvelope::STATUS_COMPLETED => 'success',
                        CrmEsignEnvelope::STATUS_DECLINED, CrmEsignEnvelope::STATUS_VOIDED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('sent_at')->dateTime('M d, Y h:i A'),
                TextColumn::make('completed_at')->dateTime('M d, Y h:i A')->placeholder('Awaiting Signature'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('signNow')
                    ->label('Review & Sign')
                    ->icon(Heroicon::PencilSquare)
                    ->color('primary')
                    ->visible(fn (CrmEsignEnvelope $record): bool => in_array($record->status, [CrmEsignEnvelope::STATUS_SENT, CrmEsignEnvelope::STATUS_VIEWED], true))
                    ->url(function (CrmEsignEnvelope $record): string {
                        $contactId = auth()->user()?->contact?->id;
                        $recToken = $contactId ? $record->recipients->firstWhere('contact_id', $contactId)?->signing_token : null;

                        return route('esign.sign.show', $recToken ?: $record->signing_token);
                    })
                    ->openUrlInNewTab(),
                Action::make('downloadCertificate')
                    ->label('Certificate PDF')
                    ->icon(Heroicon::ArrowDownTray)
                    ->color('success')
                    ->visible(fn (CrmEsignEnvelope $record): bool => $record->status === CrmEsignEnvelope::STATUS_COMPLETED)
                    ->url(function (CrmEsignEnvelope $record): string {
                        $contactId = auth()->user()?->contact?->id;
                        $recToken = $contactId ? $record->recipients->firstWhere('contact_id', $contactId)?->signing_token : null;

                        return route('esign.sign.certificate', $recToken ?: $record->signing_token);
                    })
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalEsignEnvelopes::route('/'),
        ];
    }
}
