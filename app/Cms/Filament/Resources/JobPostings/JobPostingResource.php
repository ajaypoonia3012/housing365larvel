<?php

namespace App\Cms\Filament\Resources\JobPostings;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\JobPostings\Pages\CreateJobPosting;
use App\Cms\Filament\Resources\JobPostings\Pages\EditJobPosting;
use App\Cms\Filament\Resources\JobPostings\Pages\ListJobPostings;
use App\Cms\Filament\Resources\JobPostings\Schemas\JobPostingForm;
use App\Cms\Filament\Resources\JobPostings\Tables\JobPostingsTable;
use App\Cms\Models\JobPosting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JobPostingResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.careers';
    }
    protected static ?string $model = JobPosting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;
    protected static \UnitEnum|string|null $navigationGroup = 'Leads & Hiring';

    protected static ?string $navigationLabel = 'Job Postings';

    protected static ?string $modelLabel = 'Job Posting';

    protected static ?string $pluralModelLabel = 'Job Postings';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('is_published', true)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $schema): Schema
    {
        return JobPostingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobPostingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobPostings::route('/'),
            'create' => CreateJobPosting::route('/create'),
            'edit' => EditJobPosting::route('/{record}/edit'),
        ];
    }
}
