<?php

namespace App\Cms\Filament\Resources\TeamMembers\Pages;

use App\Cms\Filament\Resources\TeamMembers\TeamMemberResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeamMember extends CreateRecord
{
    protected static string $resource = TeamMemberResource::class;
}
