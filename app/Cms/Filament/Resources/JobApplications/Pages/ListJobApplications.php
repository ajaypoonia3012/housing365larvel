<?php

namespace App\Cms\Filament\Resources\JobApplications\Pages;

use App\Cms\Filament\Resources\JobApplications\JobApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;
}
