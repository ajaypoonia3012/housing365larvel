<?php

namespace App\Cms\Filament\Resources\TeamMembers;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Cms\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Cms\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Cms\Filament\Resources\TeamMembers\Schemas\TeamMemberForm;
use App\Cms\Filament\Resources\TeamMembers\Tables\TeamMembersTable;
use App\Cms\Models\TeamMember;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TeamMemberResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.team_members';
    }
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return TeamMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeamMembersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
