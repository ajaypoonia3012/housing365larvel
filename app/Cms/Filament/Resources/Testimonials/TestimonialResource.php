<?php

namespace App\Cms\Filament\Resources\Testimonials;

use App\Core\Access\ChecksResourcePermission;
use App\Cms\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Cms\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Cms\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Cms\Filament\Resources\Testimonials\Schemas\TestimonialForm;
use App\Cms\Filament\Resources\Testimonials\Tables\TestimonialsTable;
use App\Cms\Models\Testimonial;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    use ChecksResourcePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.testimonials';
    }
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Star;

    protected static \UnitEnum|string|null $navigationGroup = 'Site Content';

    public static function form(Schema $schema): Schema
    {
        return TestimonialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TestimonialsTable::configure($table);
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
            'index' => ListTestimonials::route('/'),
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
        ];
    }
}
