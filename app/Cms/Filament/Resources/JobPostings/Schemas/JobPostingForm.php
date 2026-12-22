<?php

namespace App\Cms\Filament\Resources\JobPostings\Schemas;

use App\Cms\Models\JobPosting;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JobPostingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Vacancy Title')
                    ->placeholder('e.g., Senior Property Manager, Leasing Specialist')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $record) {
                        if (! $record && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),

                TextInput::make('slug')
                    ->label('URL Slug')
                    ->placeholder('e.g., senior-property-manager')
                    ->maxLength(255)
                    ->helperText('Auto-generated from vacancy title if left blank.')
                    ->unique(JobPosting::class, 'slug', ignoreRecord: true),

                Select::make('department')
                    ->label('Department')
                    ->options(JobPosting::departments())
                    ->required()
                    ->default('Leasing & Property Management'),

                Select::make('employment_type')
                    ->label('Employment Type')
                    ->options(JobPosting::employmentTypes())
                    ->required()
                    ->default('Full-time'),

                Select::make('workplace_arrangement')
                    ->label('Workplace Arrangement')
                    ->options(JobPosting::workplaceArrangements())
                    ->required()
                    ->default('Hybrid'),

                TextInput::make('location')
                    ->label('Job Location / Metro')
                    ->placeholder('e.g., Toronto, ON / Remote - Canada')
                    ->required()
                    ->default('Toronto, ON'),

                TextInput::make('salary_range')
                    ->label('Salary Range (Optional)')
                    ->placeholder('e.g., $75,000 - $95,000 / year'),

                Select::make('currency')
                    ->label('Currency')
                    ->options([
                        'CAD' => 'CAD ($)',
                        'USD' => 'USD ($)',
                    ])
                    ->default('CAD')
                    ->required(),

                Textarea::make('summary')
                    ->label('Short Summary (Overview Card)')
                    ->placeholder('1-2 sentence compelling summary of why this role matters at Housing365...')
                    ->rows(2)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('Full Role Description')
                    ->placeholder('Detailed description of the opportunity, team mission, and impact...')
                    ->required()
                    ->rows(8)
                    ->columnSpanFull(),

                Textarea::make('responsibilities')
                    ->label('Key Responsibilities')
                    ->placeholder("Enter key responsibilities (one per line or formatted bullet points):\n• Lead high-velocity tenant placements\n• Oversee landlord onboarding and unit valuations\n• Coordinate showing logistics with regional agents")
                    ->rows(6)
                    ->columnSpanFull(),

                Textarea::make('requirements')
                    ->label('Qualifications & Requirements')
                    ->placeholder("Enter requirements (one per line or formatted bullet points):\n• 3+ years experience in Canadian/US residential leasing\n• Strong communication, CRM fluency, and negotiation skills\n• Valid provincial real estate license or equivalent accreditation")
                    ->rows(6)
                    ->columnSpanFull(),

                Textarea::make('benefits')
                    ->label('Benefits & Perks')
                    ->placeholder("Enter benefits (one per line or formatted bullet points):\n• Comprehensive health, dental, and vision benefits\n• Competitive base salary plus performance incentives\n• Hybrid flexibility with home office stipend\n• Professional licensing support and continuing education")
                    ->rows(5)
                    ->columnSpanFull(),

                DateTimePicker::make('deadline_at')
                    ->label('Application Deadline')
                    ->helperText('Leave empty for ongoing/open-until-filled vacancies.'),

                Toggle::make('is_published')
                    ->label('Publish on Public Careers Site')
                    ->default(false)
                    ->helperText('When enabled and before the deadline, this vacancy will be visible to applicants.'),

                DateTimePicker::make('published_at')
                    ->label('First Published At')
                    ->disabled(),

                Toggle::make('is_featured')
                    ->label('Featured Vacancy')
                    ->default(false)
                    ->helperText('Pin this vacancy to the top of the Careers page.'),

                TextInput::make('sort_order')
                    ->label('Display Order')
                    ->numeric()
                    ->default(0),

                Toggle::make('auto_post_linkedin')
                    ->label('Auto-Post to Company LinkedIn Page on Publish')
                    ->default(true)
                    ->helperText('When enabled and LinkedIn is connected, publishing this vacancy automatically shares a hiring update on the Housing365 LinkedIn Company Page.'),

                TextInput::make('linkedin_status')
                    ->label('LinkedIn Status')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder('pending'),

                Textarea::make('linkedin_caption')
                    ->label('Custom LinkedIn Hiring Post Caption (Optional)')
                    ->placeholder('Leave blank to auto-generate a structured announcement from role title, location, salary range, and apply link.')
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
