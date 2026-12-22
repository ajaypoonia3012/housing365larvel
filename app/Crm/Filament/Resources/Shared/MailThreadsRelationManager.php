<?php

namespace App\Crm\Filament\Resources\Shared;

use App\Crm\Mailbox\Filament\Pages\MailboxPage;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Crm\Mailbox\Services\MailboxService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class MailThreadsRelationManager extends RelationManager
{
    protected static string $relationship = 'mailThreads';

    protected static ?string $title = 'Synced Emails & Messages';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        CrmMailThread::CHANNEL_PORTAL => 'Portal',
                        CrmMailThread::CHANNEL_SYSTEM => 'Automated',
                        default => 'Email',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        CrmMailThread::CHANNEL_PORTAL => 'info',
                        CrmMailThread::CHANNEL_SYSTEM => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('participant_name')->label('With')->description(fn (CrmMailThread $r) => $r->participant_email)->searchable(),
                TextColumn::make('subject')->weight('bold')->limit(42)->description(fn (CrmMailThread $r) => $r->snippet),
                TextColumn::make('message_count')->label('Msgs')->badge(),
                TextColumn::make('last_message_at')->label('Updated')->dateTime('M d, Y h:i A')->sortable(),
            ])
            ->defaultSort('last_message_at', 'desc')
            ->headerActions([
                Action::make('quickCompose')
                    ->label('Send Synced Email')
                    ->icon(Heroicon::Envelope)
                    ->color('info')
                    ->form([
                        TextInput::make('to_email')
                            ->label('Recipient Email')
                            ->email()
                            ->default(fn (): string => $this->resolveDefaultRecipientEmail())
                            ->required(),
                        TextInput::make('subject')->required()->maxLength(255),
                        Textarea::make('body_text')->label('Message')->rows(4)->required(),
                    ])
                    ->action(function (array $data, MailboxService $mailbox): void {
                        $owner = $this->getOwnerRecord();
                        $hints = [];

                        if ($owner instanceof CrmContact) {
                            $hints['contact_id'] = $owner->id;
                        } elseif ($owner instanceof CrmUnit) {
                            $hints['unit_id'] = $owner->id;
                            $hints['property_id'] = $owner->property_id;
                        } elseif ($owner instanceof Lease) {
                            $hints['lease_id'] = $owner->id;
                            $hints['property_id'] = $owner->property_id;
                            $hints['unit_id'] = $owner->unit_id;
                        } elseif ($owner instanceof WorkOrder) {
                            $hints['work_order_id'] = $owner->id;
                            $hints['property_id'] = $owner->property_id;
                            $hints['unit_id'] = $owner->unit_id;
                            $hints['lease_id'] = $owner->lease_id;
                        } elseif ($owner instanceof RentalApplication) {
                            $hints['application_id'] = $owner->id;
                            $hints['property_id'] = $owner->property_id;
                            $hints['unit_id'] = $owner->unit_id;
                            $hints['contact_id'] = $owner->applicant_contact_id;
                        } elseif ($owner instanceof CrmTransaction) {
                            $hints['transaction_id'] = $owner->id;
                            $hints['property_id'] = $owner->property_id;
                            $hints['unit_id'] = $owner->unit_id;
                            $hints['lease_id'] = $owner->lease_id;
                            $hints['contact_id'] = $owner->primary_contact_id;
                        }

                        $mailbox->sendEmail(array_merge($hints, $data), auth()->user());
                        Notification::make()->title("Email sent to {$data['to_email']} & synced")->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('inspectThread')
                    ->label('Read')
                    ->icon(Heroicon::Eye)
                    ->modalHeading(fn (CrmMailThread $record): string => $record->subject)
                    ->modalContent(function (CrmMailThread $record): HtmlString {
                        $html = '<div style="display:flex;flex-direction:column;gap:0.75rem;">';
                        foreach ($record->messages()->get() as $msg) {
                            $time = ($msg->sent_at ?? $msg->received_at ?? $msg->created_at)?->format('M d, Y h:i A');
                            $html .= '<div style="padding:0.8rem;border:1px solid #E2E8F0;border-radius:0.65rem;background:#F8FAFC;">'
                                . '<div style="display:flex;justify-content:space-between;font-size:0.75rem;margin-bottom:0.35rem;">'
                                . '<strong>' . e($msg->from_name ?: $msg->from_email) . '</strong>'
                                . '<span style="color:#64748B;">' . e((string) $time) . '</span>'
                                . '</div>'
                                . '<div style="font-size:0.82rem;color:#1E293B;white-space:pre-line;">' . e((string) $msg->body_text) . '</div>'
                                . '</div>';
                        }
                        $html .= '</div>';

                        return new HtmlString($html);
                    })
                    ->modalSubmitAction(false),
                Action::make('openMailbox')
                    ->label('Open in Mailbox')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->url(fn (CrmMailThread $record): string => MailboxPage::getUrl(['selectedThreadId' => $record->id])),
            ]);
    }

    protected function resolveDefaultRecipientEmail(): string
    {
        $owner = $this->getOwnerRecord();

        if ($owner instanceof CrmContact) {
            return (string) ($owner->email ?? '');
        }
        if ($owner instanceof CrmUnit) {
            return (string) ($owner->leases()->where('status', Lease::STATUS_ACTIVE)->first()?->tenants()->first()?->email ?? '');
        }
        if ($owner instanceof Lease) {
            return (string) ($owner->tenants()->first()?->email ?? '');
        }
        if ($owner instanceof WorkOrder) {
            return (string) ($owner->requestedBy?->email ?? $owner->vendor?->email ?? '');
        }
        if ($owner instanceof RentalApplication) {
            return (string) ($owner->applicant?->email ?? '');
        }
        if ($owner instanceof CrmTransaction) {
            return (string) ($owner->primaryContact?->email ?? '');
        }

        return '';
    }
}
