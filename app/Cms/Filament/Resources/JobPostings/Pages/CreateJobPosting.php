<?php

namespace App\Cms\Filament\Resources\JobPostings\Pages;

use App\Cms\Filament\Resources\JobPostings\JobPostingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateJobPosting extends CreateRecord
{
    protected static string $resource = JobPostingResource::class;
}
