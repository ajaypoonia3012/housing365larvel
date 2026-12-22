<?php

namespace App\Cms\Filament\Resources\JobApplications\Tables;

use App\Cms\Models\JobApplication;
use App\Cms\Models\JobPosting;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class JobApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Candidate')
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->sortable(['first_name', 'last_name'])
                    ->weight('bold')
                    ->description(fn (JobApplication $record): string => $record->email . ($record->phone ? ' • ' . $record->phone : '')),

                TextColumn::make('jobPosting.title')
                    ->label('Target Vacancy')
                    ->searchable()
                    ->sortable()
                    ->limit(35)
                    ->tooltip(fn ($record) => $record->jobPosting?->title),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (JobApplication $record): string => $record->status_label)
                    ->color(fn (JobApplication $record): string => $record->status_color)
                    ->sortable(),

                TextColumn::make('resume_original_name')
                    ->label('Resume')
                    ->limit(20)
                    ->icon(Heroicon::DocumentText)
                    ->color('info')
                    ->tooltip(fn ($record) => $record->resume_original_name),

                TextColumn::make('created_at')
                    ->label('Applied Date')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('job_posting_id')
                    ->label('Vacancy')
                    ->relationship('jobPosting', 'title')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Candidate Status')
                    ->options(JobApplication::statuses()),
            ])
            ->recordActions([
                Action::make('download_resume')
                    ->label('Resume')
                    ->icon(Heroicon::ArrowDownTray)
                    ->color('primary')
                    ->visible(fn (JobApplication $record) => ! empty($record->resume_path) && Storage::disk('local')->exists($record->resume_path))
                    ->action(function (JobApplication $record) {
                        return Storage::disk('local')->download(
                            $record->resume_path,
                            $record->resume_original_name ?: 'resume.pdf'
                        );
                    }),
                Action::make('updateStatus')
                    ->label('Change Status')
                    ->icon(Heroicon::ArrowPath)
                    ->color('gray')
                    ->form([
                        Select::make('status')
                            ->label('New Candidate Status')
                            ->options(JobApplication::statuses())
                            ->required(),
                    ])
                    ->action(function (JobApplication $record, array $data) {
                        $record->update(['status' => $data['status']]);
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
