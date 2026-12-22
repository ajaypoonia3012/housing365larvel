<?php

namespace App\Cms\Filament\Resources\Properties\Pages;

use App\Cms\Filament\Resources\Properties\PropertyResource;
use App\Cms\Services\PropertyCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_csv_template')
                ->label('Download CSV Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function () {
                    $csv = PropertyCsvImporter::generateTemplateCsv();

                    return response()->streamDownload(
                        fn () => print($csv),
                        'housing365-properties-import-template.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8']
                    );
                }),

            Action::make('import_csv')
                ->label('Bulk Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading('Bulk Import Properties from CSV')
                ->modalDescription('Upload a CSV spreadsheet (up to 1,000 rows) with at least "title", "city", and "price" columns. Pipe-separate (|) multiple gallery URLs and amenities.')
                ->modalSubmitActionLabel('Run CSV Import')
                ->schema([
                    FileUpload::make('csv_file')
                        ->label('CSV Spreadsheet File')
                        ->disk('local')
                        ->directory('tmp-imports')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/x-csv',
                            'text/x-csv',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(10240)
                        ->required()
                        ->helperText('Supported columns: title, slug, property_type, address, city, state, country, postal_code, price, price_frequency, bedrooms, bathrooms, sqft, status, featured, latitude, longitude, image, gallery, amenities, description, show_on_website, available_date, furnished, parking_spaces, heat_included, water_included, electricity_included, incentives, virtual_tour_url.'),

                    Select::make('duplicate_mode')
                        ->label('When Slug Already Exists')
                        ->options([
                            'skip' => 'Skip existing property (Recommended)',
                            'update' => 'Update existing property with CSV values',
                            'create_unique' => 'Import as new listing with unique slug suffix',
                        ])
                        ->default('skip')
                        ->required(),

                    Toggle::make('publish_on_website')
                        ->label('Publish imported listings on website immediately')
                        ->helperText('Applies when the CSV does not explicitly set a show_on_website column.')
                        ->default(true),
                ])
                ->action(function (array $data, PropertyCsvImporter $importer): void {
                    $relativePath = $data['csv_file'] ?? null;
                    if (!$relativePath || !Storage::disk('local')->exists($relativePath)) {
                        Notification::make()
                            ->title('CSV upload missing')
                            ->body('The uploaded CSV file could not be found on disk.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = $importer->importFromPath(
                            $fullPath,
                            $data['duplicate_mode'] ?? 'skip',
                            (bool) ($data['publish_on_website'] ?? true)
                        );
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }

                    $summary = "Created: {$result['created']} | Updated: {$result['updated']} | Skipped: {$result['skipped']}";

                    if (!empty($result['errors'])) {
                        $previewErrors = implode("\n", array_slice($result['errors'], 0, 5));
                        $extraCount = count($result['errors']) - 5;
                        $suffix = $extraCount > 0 ? "\n(+{$extraCount} more row warnings)" : '';

                        Notification::make()
                            ->title('CSV Import Completed with Warnings')
                            ->body("{$summary}\n\n{$previewErrors}{$suffix}")
                            ->warning()
                            ->persistent()
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->title('CSV Import Successful')
                        ->body($summary)
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }
}
