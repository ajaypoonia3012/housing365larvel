<?php

namespace App\Cms\Filament\Resources\JobApplications;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\JobApplications\Pages\EditJobApplication;
use App\Cms\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Cms\Filament\Resources\JobApplications\Schemas\JobApplicationForm;
use App\Cms\Filament\Resources\JobApplications\Tables\JobApplicationsTable;
use App\Cms\Models\JobApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JobApplicationResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.careers';
    }
    protected static ?string $model = JobApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;
    protected static \UnitEnum|string|null $navigationGroup = 'Leads & Hiring';

    protected static ?string $navigationLabel = 'Job Applications';

    protected static ?string $modelLabel = 'Candidate Application';

    protected static ?string $pluralModelLabel = 'Candidate Applications';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereIn('status', ['applied', 'under_review'])->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return JobApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplications::route('/'),
            'edit' => EditJobApplication::route('/{record}/edit'),
        ];
    }
}
