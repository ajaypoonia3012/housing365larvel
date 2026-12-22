<?php

namespace App\Cms\Filament\Resources\JobApplications\Schemas;

use App\Cms\Models\JobApplication;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class JobApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('job_posting_id')
                    ->label('Target Job Vacancy')
                    ->relationship('jobPosting', 'title')
                    ->required()
                    ->disabled(),

                Select::make('status')
                    ->label('Candidate Status')
                    ->options(JobApplication::statuses())
                    ->required()
                    ->default('applied'),

                TextInput::make('first_name')
                    ->label('First Name')
                    ->required(),

                TextInput::make('last_name')
                    ->label('Last Name')
                    ->required(),

                TextInput::make('email')
                    ->label('Email Address')
                    ->email()
                    ->required(),

                TextInput::make('phone')
                    ->label('Phone Number')
                    ->tel(),

                TextInput::make('linkedin_url')
                    ->label('LinkedIn Profile URL')
                    ->url(),

                TextInput::make('portfolio_url')
                    ->label('Portfolio / Website URL')
                    ->url(),

                TextInput::make('resume_original_name')
                    ->label('Uploaded Resume File')
                    ->disabled()
                    ->columnSpanFull(),

                Textarea::make('cover_letter')
                    ->label('Cover Letter / Candidate Note')
                    ->rows(5)
                    ->columnSpanFull(),

                Textarea::make('internal_notes')
                    ->label('Internal Recruitment Summary')
                    ->placeholder('Executive summary of candidate fit, interview impressions, or salary expectations...')
                    ->rows(3)
                    ->columnSpanFull(),

                Repeater::make('notes')
                    ->relationship('notes')
                    ->label('Interview & Recruitment Activity Log')
                    ->schema([
                        Textarea::make('note')
                            ->label('Activity Note')
                            ->placeholder('Screening notes, interview feedback, reference check outcome, or compensation notes...')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('author_name')
                            ->label('Logged By')
                            ->default(fn () => auth()->user()?->name ?? 'Admin')
                            ->required(),
                        TextInput::make('status_at_time')
                            ->label('Status at Time')
                            ->default(fn ($get) => $get('../../status') ?? 'applied')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->defaultItems(0)
                    ->addActionLabel('+ Add Recruitment Note')
                    ->columnSpanFull(),
            ]);
    }
}
