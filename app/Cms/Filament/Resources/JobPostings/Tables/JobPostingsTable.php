<?php

namespace App\Cms\Filament\Resources\JobPostings\Tables;

use App\Cms\Filament\Resources\JobPostings\Actions\PostToLinkedInAction;
use App\Cms\Models\JobPosting;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JobPostingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Job Vacancy')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (JobPosting $record): string => $record->location . ' • ' . $record->employment_type . ' (' . $record->workplace_arrangement . ')'),

                TextColumn::make('department')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('applications_count')
                    ->label('Applicants')
                    ->counts('applications')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray'),

                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('linkedin_status')
                    ->label('LinkedIn')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ucfirst($state ?: 'pending'))
                    ->color(fn (?string $state): string => match ($state) {
                        'posted' => 'success',
                        'queued' => 'info',
                        'failed' => 'danger',
                        'skipped' => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (JobPosting $record): ?string => $record->linkedin_error ?: $record->linkedin_post_urn),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function (JobPosting $record): string {
                        if (! $record->is_published) {
                            return 'Draft';
                        }
                        if ($record->isExpired()) {
                            return 'Expired';
                        }
                        return 'Active';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Expired' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('deadline_at')
                    ->label('Deadline')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->placeholder('Open until filled'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->options(JobPosting::departments()),
                SelectFilter::make('employment_type')
                    ->options(JobPosting::employmentTypes()),
                SelectFilter::make('is_published')
                    ->label('Publication')
                    ->options([
                        '1' => 'Published',
                        '0' => 'Draft / Unpublished',
                    ]),
            ])
            ->recordActions([
                Action::make('togglePublish')
                    ->label(fn (JobPosting $record) => $record->is_published ? 'Unpublish' : 'Publish')
                    ->icon(fn (JobPosting $record) => $record->is_published ? Heroicon::EyeSlash : Heroicon::CheckCircle)
                    ->color(fn (JobPosting $record) => $record->is_published ? 'warning' : 'success')
                    ->action(function (JobPosting $record) {
                        $record->update([
                            'is_published' => ! $record->is_published,
                            'published_at' => (! $record->is_published && ! $record->published_at) ? now() : $record->published_at,
                        ]);
                    }),
                Action::make('view_public')
                    ->label('Public View')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (JobPosting $record): string => route('careers.show', $record->slug))
                    ->openUrlInNewTab(),
                PostToLinkedInAction::make(),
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
