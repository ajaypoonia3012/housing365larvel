<?php

namespace App\Cms\Filament\Resources\BlogPosts\Pages;

use App\Cms\Filament\Resources\BlogPosts\BlogPostResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;
}
