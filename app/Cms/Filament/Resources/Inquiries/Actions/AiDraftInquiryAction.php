<?php

namespace App\Cms\Filament\Resources\Inquiries\Actions;

use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Website\Services\PropertyContentAiService;
use App\Crm\Mailbox\Services\MailboxService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class AiDraftInquiryAction
{
    public static function make(?callable $afterCallback = null): Action
    {
        return Action::make('aiDraftReply')
            ->label('AI Draft Reply')
            ->icon(Heroicon::Sparkles)
            ->color('primary')
            ->modalHeading(fn (Inquiry $record): string => "Gemini AI Reply & Triage — {$record->name}")
            ->modalDescription('Generates a grounded reply referencing matching Housing365 inventory, logs an internal draft note, and recommends pipeline triage.')
            ->form([
                Select::make('tone')
                    ->label('Response Tone')
                    ->options([
                        'helpful' => 'Helpful & Prompt Concierge',
                        'tour_invite' => 'Tour & Application Focused',
                        'owner_consultation' => 'Owner Valuation & Onboarding',
                        'waitlist' => 'Polite Waitlist / Alternate Listings',
                    ])
                    ->default('helpful')
                    ->required(),
                Select::make('matched_property_id')
                    ->label('Reference Specific Property (Optional)')
                    ->options(fn () => Property::where('status', 'Available')->orderBy('title')->pluck('title', 'id'))
                    ->searchable()
                    ->placeholder('Auto-detect from inquiry message / city'),
                Textarea::make('custom_instructions')
                    ->label('Custom Staff Cue (Optional)')
                    ->placeholder('e.g. Confirm Saturday 2 PM showing slots are open and offer direct application link...')
                    ->rows(2),
                Toggle::make('apply_triage')
                    ->label('Apply AI recommended Stage & Priority')
                    ->default(true),
                Toggle::make('send_via_mailbox')
                    ->label('Send reply immediately via CRM Mailbox (otherwise saves as Review Note only)')
                    ->default(false),
            ])
            ->action(function (Inquiry $record, array $data, PropertyContentAiService $ai, MailboxService $mailbox) use ($afterCallback): void {
                try {
                    $matched = ! empty($data['matched_property_id'])
                        ? Property::find((int) $data['matched_property_id'])
                        : null;

                    $result = $ai->draftInquiryReply(
                        inquiry: $record,
                        tone: (string) ($data['tone'] ?? 'helpful'),
                        customInstructions: (string) ($data['custom_instructions'] ?? ''),
                        matchedProperty: $matched,
                    );

                    if (! empty($data['apply_triage'])) {
                        $record->update([
                            'stage' => $result['suggested_stage'],
                            'priority' => $result['suggested_priority'],
                        ]);
                    }

                    $noteContent = "[Gemini AI Draft Reply]\n"
                        . "Subject: {$result['subject']}\n"
                        . "Triage: Stage '{$result['suggested_stage']}', Priority '{$result['suggested_priority']}'\n"
                        . "Summary: {$result['internal_summary']}\n\n"
                        . $result['reply_body'];

                    $record->addNote($noteContent);

                    $sentMailbox = false;
                    if (! empty($data['send_via_mailbox']) && filled($record->email) && filter_var($record->email, FILTER_VALIDATE_EMAIL)) {
                        $mailbox->sendEmail([
                            'to_email' => $record->email,
                            'to_name' => $record->name,
                            'subject' => $result['subject'],
                            'body_text' => $result['reply_body'],
                            'property_id' => $result['matched_property_id'],
                        ], auth()->user());
                        $sentMailbox = true;
                    }

                    if ($afterCallback) {
                        $afterCallback($record);
                    }

                    Notification::make()
                        ->title($sentMailbox ? 'AI Reply sent via CRM Mailbox & saved to Notes' : 'AI Draft Reply saved to Inquiry Notes')
                        ->body($result['internal_summary'])
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('Gemini AI unavailable')
                        ->body($e->getMessage())
                        ->warning()
                        ->send();
                }
            });
    }
}
