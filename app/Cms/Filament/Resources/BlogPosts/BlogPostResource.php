<?php

namespace App\Cms\Filament\Resources\BlogPosts;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Cms\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Cms\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Cms\Filament\Resources\BlogPosts\Schemas\BlogPostForm;
use App\Cms\Filament\Resources\BlogPosts\Tables\BlogPostsTable;
use App\Cms\Models\BlogPost;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BlogPostResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.blog_posts';
    }
    protected static ?string $model = BlogPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Newspaper;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return BlogPostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BlogPostsTable::configure($table);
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
            'index' => ListBlogPosts::route('/'),
            'create' => CreateBlogPost::route('/create'),
            'edit' => EditBlogPost::route('/{record}/edit'),
        ];
    }
}
