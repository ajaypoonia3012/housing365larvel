<?php

namespace App\Cms\Filament\Resources\Properties\Pages;

use App\Cms\Filament\Resources\Properties\PropertyResource;
use App\Core\Models\Property;
use App\Website\Services\PropertyContentAiService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ai_generate_copy')
                ->label('AI Listing Copy')
                ->icon(Heroicon::Sparkles)
                ->color('primary')
                ->modalHeading('Generate Website Listing Copy & SEO with Gemini')
                ->modalDescription('Uses verified specs, utilities, parking, and amenities to populate the Marketing & SEO fields cleanly.')
                ->form([
                    Select::make('tone')
                        ->label('Editorial Tone')
                        ->options(PropertyContentAiService::copyTones())
                        ->default('luxury')
                        ->required(),
                    Textarea::make('focus_notes')
                        ->label('Optional Marketing Angle / Highlights')
                        ->placeholder('e.g. Emphasize steps to TTC, pet-friendly building, and heated underground parking...')
                        ->rows(3),
                ])
                ->action(function (array $data, PropertyContentAiService $ai): void {
                    /** @var Property $record */
                    $record = $this->record;

                    try {
                        $copy = $ai->generateListingCopy(
                            property: $record,
                            tone: (string) ($data['tone'] ?? 'luxury'),
                            focusNotes: (string) ($data['focus_notes'] ?? ''),
                        );

                        $details = (array) ($record->details ?? []);
                        $details['listing_overview'] = $copy['listing_overview'];
                        $details['ad_title'] = $copy['ad_title'];
                        $details['meta_description'] = $copy['meta_description'];
                        $details['ad_description_long'] = $copy['ad_description_long'];

                        $record->update([
                            'description' => $copy['description'],
                            'details' => $details,
                        ]);

                        $this->fillForm();

                        Notification::make()
                            ->title('Listing description & SEO copy generated')
                            ->body('Updated Website Description, Listing Overview, Ad Title, Meta Description & Syndication Copy.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gemini AI unavailable')
                            ->body($e->getMessage())
                            ->warning()
                            ->send();
                    }
                }),
            Action::make('ai_generate_visual')
                ->label('AI Property Visual')
                ->icon(Heroicon::Photo)
                ->color('success')
                ->modalHeading('Generate Property Visual with Gemini Nano Banana 3')
                ->modalDescription('Creates a high-resolution architectural or virtually staged image and adds it directly to this property’s gallery or cover photo.')
                ->form([
                    Select::make('scene_style')
                        ->label('Scene / Staging Style')
                        ->options(PropertyContentAiService::visualScenes())
                        ->default('living_room_staging')
                        ->required(),
                    Select::make('aspect_ratio')
                        ->label('Aspect Ratio')
                        ->options([
                            '16:9' => '16:9 (Widescreen Hero / Gallery)',
                            '4:3' => '4:3 (Standard Listing Card)',
                            '1:1' => '1:1 (Square Social / Feed)',
                        ])
                        ->default('16:9')
                        ->required(),
                    Select::make('image_size')
                        ->label('Resolution')
                        ->options([
                            '1K' => '1K (Fast Preview)',
                            '2K' => '2K (High-Definition Listing)',
                            '4K' => '4K (Ultra-Sharp Hero)',
                        ])
                        ->default('2K')
                        ->required(),
                    Toggle::make('save_to_cover')
                        ->label('Set as Primary Cover Image (otherwise adds to 15-Image Gallery)')
                        ->default(false),
                    Textarea::make('custom_prompt')
                        ->label('Custom Art Direction / Notes (Required for Custom style)')
                        ->placeholder('e.g. Bright morning light, minimalist Scandinavian dining nook looking onto greenery...')
                        ->rows(3),
                ])
                ->action(function (array $data, PropertyContentAiService $ai): void {
                    /** @var Property $record */
                    $record = $this->record;

                    try {
                        $visual = $ai->generatePropertyVisual(
                            property: $record,
                            sceneStyle: (string) ($data['scene_style'] ?? 'twilight_exterior'),
                            customPrompt: (string) ($data['custom_prompt'] ?? ''),
                            aspectRatio: (string) ($data['aspect_ratio'] ?? '16:9'),
                            imageSize: (string) ($data['image_size'] ?? '2K'),
                            saveToCover: (bool) ($data['save_to_cover'] ?? false),
                        );

                        $this->fillForm();

                        Notification::make()
                            ->title('Property visual generated & saved')
                            ->body("Saved to {$visual['path']}.")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gemini Image AI unavailable')
                            ->body($e->getMessage())
                            ->warning()
                            ->send();
                    }
                }),
            Action::make('view_on_website')
                ->label('View on Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url(fn ($record) => route('properties.show', $record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
