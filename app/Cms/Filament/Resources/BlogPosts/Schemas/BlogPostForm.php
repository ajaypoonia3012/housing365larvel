<?php

namespace App\Cms\Filament\Resources\BlogPosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $record): void {
                        if (! $record && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->unique(ignoreRecord: true)
                    ->maxLength(255)
                    ->helperText('Auto-generated from title if left blank.'),
                TextInput::make('category')
                    ->required()
                    ->default('Rental Guide'),
                TextInput::make('meta_description')
                    ->label('Meta Description (SEO)')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('excerpt')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('content')
                    ->label('Article Content (Body)')
                    ->default(null)
                    ->rows(12)
                    ->columnSpanFull(),
                TagsInput::make('tags')
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->image(),
                TextInput::make('author_name')
                    ->required()
                    ->default('Housing365 Editorial'),
                TextInput::make('read_time')
                    ->required()
                    ->default('4 min read'),
                Toggle::make('is_published')
                    ->required(),
                DateTimePicker::make('published_at'),
                Textarea::make('linkedin_caption')
                    ->label('LinkedIn Share Caption')
                    ->rows(4)
                    ->columnSpanFull(),
                TextInput::make('linkedin_status')
                    ->label('LinkedIn Status')
                    ->default('draft')
                    ->disabled(),
                DateTimePicker::make('linkedin_posted_at')
                    ->label('LinkedIn Posted At')
                    ->disabled(),
                TextInput::make('linkedin_post_id')
                    ->label('LinkedIn Post ID')
                    ->disabled(),
            ]);
    }
}
