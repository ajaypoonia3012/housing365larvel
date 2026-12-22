<?php

namespace App\Cms\Filament\Resources\Inquiries\Schemas;

use App\Core\Models\Inquiry;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class InquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Lead / Contact Name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email Address')
                    ->email(),
                TextInput::make('phone')
                    ->label('Phone Number')
                    ->tel(),
                Select::make('lead_type')
                    ->label('Lead Category')
                    ->options(Inquiry::leadTypes())
                    ->default('general')
                    ->required()
                    ->live(),
                Select::make('stage')
                    ->label('Pipeline Stage')
                    ->options(fn ($get) => Inquiry::getStagesForType($get('lead_type')))
                    ->default('new')
                    ->required(),
                Select::make('priority')
                    ->label('Priority Level')
                    ->options(Inquiry::priorities())
                    ->default('normal')
                    ->required(),
                DatePicker::make('follow_up_date')
                    ->label('Next Follow-Up Date'),
                Select::make('assigned_to')
                    ->label('Assigned Team Member')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('source')
                    ->label('Lead Source')
                    ->default('Website Contact'),
                TextInput::make('city')
                    ->label('Target City / Metro'),
                TextInput::make('budget')
                    ->label('Estimated Budget / Rent Price'),
                TextInput::make('service_type')
                    ->label('Requested Service'),
                TextInput::make('subject')
                    ->label('Subject / Context')
                    ->columnSpanFull(),
                Textarea::make('message')
                    ->label('Inbound Inquiry Message')
                    ->rows(4)
                    ->columnSpanFull(),

                // Internal Notes & Activity Repeater
                Repeater::make('notes')
                    ->relationship('notes')
                    ->label('Internal Notes & Follow-Up History')
                    ->schema([
                        Textarea::make('note')
                            ->label('Note Content')
                            ->placeholder('Enter call summary, landlord requirements, showing outcome, or next steps...')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('author_name')
                            ->label('Note Author')
                            ->default(fn () => auth()->user()?->name ?? 'Admin')
                            ->required(),
                        TextInput::make('stage_at_time')
                            ->label('Stage when Logged')
                            ->default(fn ($get) => $get('../../stage') ?? 'new')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->defaultItems(0)
                    ->addActionLabel('+ Add New Note to this Lead')
                    ->columnSpanFull(),
            ]);
    }
}
