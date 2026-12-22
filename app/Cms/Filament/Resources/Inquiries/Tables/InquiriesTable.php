<?php

namespace App\Cms\Filament\Resources\Inquiries\Tables;

use App\Cms\Filament\Resources\Inquiries\Actions\AiDraftInquiryAction;
use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Contact')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Inquiry $record): string => $record->phone ?? $record->email ?? ''),

                TextColumn::make('lead_type')
                    ->label('Lead Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'owner' => 'Owner',
                        'tenant' => 'Tenant',
                        'investor' => 'Investor',
                        default => 'General',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'owner' => 'info',
                        'tenant' => 'success',
                        'investor' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('stage')
                    ->label('Pipeline Stage')
                    ->badge()
                    ->formatStateUsing(fn (Inquiry $record): string => $record->stage_label)
                    ->color(fn (Inquiry $record): string => $record->stage_color),

                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'high' => 'warning',
                        'low' => 'gray',
                        default => 'info',
                    }),

                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('notes_count')
                    ->label('Notes')
                    ->counts('notes')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'info' : 'gray'),

                TextColumn::make('follow_up_date')
                    ->label('Follow-up')
                    ->date('M d, Y')
                    ->sortable()
                    ->placeholder('None scheduled')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('lead_type')
                    ->label('Lead Category')
                    ->options(Inquiry::leadTypes()),

                SelectFilter::make('priority')
                    ->options(Inquiry::priorities()),
            ])
            ->recordActions([
                AiDraftInquiryAction::make(),

                // 1. Quick Add Note Action
                Action::make('addNote')
                    ->label('Add Note')
                    ->icon(Heroicon::PencilSquare)
                    ->color('info')
                    ->form([
                        Textarea::make('note')
                            ->label('Internal Note')
                            ->placeholder('Enter call notes, requirements, or showing feedback...')
                            ->required()
                            ->rows(4),
                        Select::make('new_stage')
                            ->label('Update Stage (Optional)')
                            ->options(fn (Inquiry $record) => Inquiry::getStagesForType($record->lead_type))
                            ->placeholder('Keep current stage'),
                    ])
                    ->action(function (Inquiry $record, array $data): void {
                        $record->addNote($data['note']);
                        if (!empty($data['new_stage'])) {
                            $record->update(['stage' => $data['new_stage']]);
                        }
                    }),

                // 2. View Notes Timeline Action
                Action::make('viewNotes')
                    ->label('History')
                    ->icon(Heroicon::DocumentText)
                    ->color('gray')
                    ->modalHeading(fn (Inquiry $record) => "Activity & Notes — {$record->name}")
                    ->modalContent(fn (Inquiry $record) => view('filament.inquiries.notes-modal', ['inquiry' => $record]))
                    ->modalSubmitAction(false),

                // 3. Quick Stage Change Action
                Action::make('changeStage')
                    ->label('Move Stage')
                    ->icon(Heroicon::ArrowPath)
                    ->color('warning')
                    ->form([
                        Select::make('stage')
                            ->label('Select New Pipeline Stage')
                            ->options(fn (Inquiry $record) => Inquiry::getStagesForType($record->lead_type))
                            ->default(fn (Inquiry $record) => $record->stage)
                            ->required(),
                        Textarea::make('note')
                            ->label('Log Note on Stage Change (Optional)')
                            ->placeholder('e.g., Scheduled property viewing for Saturday at 2 PM')
                            ->rows(2),
                    ])
                    ->action(function (Inquiry $record, array $data): void {
                        $record->update(['stage' => $data['stage']]);
                        if (!empty($data['note'])) {
                            $record->addNote($data['note']);
                        }
                    }),

                // 4. Promote Inquiry to CRM Contact
                Action::make('promoteToCrm')
                    ->label('Send to CRM')
                    ->icon(Heroicon::UserPlus)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Inquiry $record): void {
                        $parts = preg_split('/\s+/', trim((string) $record->name), 2);
                        $contactType = match ($record->lead_type) {
                            'owner' => CrmContact::TYPE_OWNER,
                            'investor' => CrmContact::TYPE_BUYER,
                            default => CrmContact::TYPE_TENANT,
                        };

                        $contact = CrmContact::firstOrCreate(
                            ['email' => $record->email],
                            [
                                'contact_type' => $contactType,
                                'first_name' => $parts[0] ?? 'Lead',
                                'last_name' => $parts[1] ?? null,
                                'phone' => $record->phone,
                                'city' => $record->city,
                                'assigned_to' => $record->assigned_to,
                                'source_inquiry_id' => $record->id,
                                'notes' => $record->message,
                            ]
                        );

                        if ($contact->wasRecentlyCreated) {
                            CrmActivity::create([
                                'subject_type' => CrmContact::class,
                                'subject_id' => $contact->id,
                                'contact_id' => $contact->id,
                                'user_id' => auth()->id(),
                                'activity_type' => 'system',
                                'summary' => "Promoted from Website Inquiry #{$record->id} ({$record->lead_type})",
                                'occurred_at' => now(),
                            ]);
                        }

                        Notification::make()
                            ->title("CRM Contact ready: {$contact->full_name}")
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
}
