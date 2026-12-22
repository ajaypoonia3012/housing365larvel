<?php

namespace Tests\Feature;

use App\Cms\Filament\Resources\Properties\Pages\ListProperties;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Cms\Services\PropertyCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PropertyCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_properties_page_displays_bulk_csv_import_and_template_actions(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@housing365.com',
        ]);

        $response = $this->actingAs($admin)->get('/admin/properties');

        $response->assertStatus(200);
        $response->assertSee('Bulk Import CSV');
        $response->assertSee('Download CSV Template');
    }

    public function test_csv_template_can_be_generated_and_imported_cleanly(): void
    {
        $templateCsv = PropertyCsvImporter::generateTemplateCsv();
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h365_tpl_' . uniqid() . '.csv';
        file_put_contents($tmpPath, $templateCsv);

        try {
            $importer = app(PropertyCsvImporter::class);
            $result = $importer->importFromPath($tmpPath, 'skip', true);

            $this->assertEquals(1, $result['created']);
            $this->assertEquals(0, $result['updated']);
            $this->assertEquals(0, $result['skipped']);
            $this->assertEmpty($result['errors']);

            $property = Property::where('slug', 'harbourfront-2br-executive-condo')->first();
            $this->assertNotNull($property);
            $this->assertEquals('Toronto', $property->city);
            $this->assertEquals('3150.00', $property->price);
            $this->assertCount(2, $property->gallery);
            $this->assertContains('In-Suite Laundry', $property->amenities);
            $this->assertTrue((bool) $property->getDetail('show_on_website'));
            $this->assertTrue((bool) $property->getDetail('heat_included'));
            $this->assertFalse((bool) $property->getDetail('electricity_included'));
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_importer_respects_duplicate_modes_skip_update_and_create_unique(): void
    {
        Property::create([
            'title' => 'Original Suite',
            'slug' => 'king-west-loft',
            'city' => 'Toronto',
            'price' => 2400.00,
            'status' => 'Available',
        ]);

        $csv = implode("\n", [
            'title,slug,city,price,bedrooms,status,amenities',
            'Updated King West Loft,king-west-loft,Toronto,"$2,950.00",2,Available,Balcony|Gym',
        ]);

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h365_dup_' . uniqid() . '.csv';
        file_put_contents($tmpPath, $csv);

        try {
            $importer = app(PropertyCsvImporter::class);

            // 1. Skip mode
            $skipResult = $importer->importFromPath($tmpPath, 'skip', true);
            $this->assertEquals(1, $skipResult['skipped']);
            $this->assertEquals('Original Suite', Property::where('slug', 'king-west-loft')->first()->title);

            // 2. Update mode
            $updateResult = $importer->importFromPath($tmpPath, 'update', true);
            $this->assertEquals(1, $updateResult['updated']);
            $updated = Property::where('slug', 'king-west-loft')->first();
            $this->assertEquals('Updated King West Loft', $updated->title);
            $this->assertEquals('2950.00', $updated->price);
            $this->assertEquals(2, $updated->bedrooms);

            // 3. Create unique mode
            $uniqueResult = $importer->importFromPath($tmpPath, 'create_unique', false);
            $this->assertEquals(1, $uniqueResult['created']);
            $this->assertDatabaseHas('properties', ['slug' => 'king-west-loft-2']);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_importer_rejects_unsafe_image_paths_and_reports_invalid_rows_without_aborting_valid_rows(): void
    {
        $csv = implode("\n", [
            'title,city,price,image',
            'Unsafe Path Suite,Toronto,2500,../../etc/passwd',
            'Missing Price Suite,Toronto,,https://images.unsplash.com/photo-1502672260266-1c1ef2d93688',
            'Valid Condo Suite,Vancouver,3200,properties/covers/valid.jpg',
        ]);

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h365_sec_' . uniqid() . '.csv';
        file_put_contents($tmpPath, $csv);

        try {
            $importer = app(PropertyCsvImporter::class);
            $result = $importer->importFromPath($tmpPath, 'skip', true);

            $this->assertEquals(1, $result['created']);
            $this->assertCount(2, $result['errors']);
            $this->assertDatabaseMissing('properties', ['title' => 'Unsafe Path Suite']);
            $this->assertDatabaseMissing('properties', ['title' => 'Missing Price Suite']);
            $this->assertDatabaseHas('properties', ['title' => 'Valid Condo Suite', 'city' => 'Vancouver']);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_filament_bulk_import_csv_action_imports_uploaded_csv_and_cleans_temp_file(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'email' => 'admin@housing365.com',
        ]);

        $csvContent = implode("\n", [
            'title,city,state,price,bedrooms,bathrooms,property_type',
            'Yorkville Luxury Suite,Toronto,Ontario,4200,2,2.5,Condo',
        ]);

        $file = UploadedFile::fake()->createWithContent('test-upload.csv', $csvContent);

        Livewire::actingAs($admin)
            ->test(ListProperties::class)
            ->callAction('import_csv', data: [
                'csv_file' => $file,
                'duplicate_mode' => 'skip',
                'publish_on_website' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('CSV Import Successful');

        $this->assertDatabaseHas('properties', [
            'title' => 'Yorkville Luxury Suite',
            'city' => 'Toronto',
            'property_type' => 'Condo',
        ]);

        $this->assertEmpty(Storage::disk('local')->files('tmp-imports'));
    }

    public function test_filament_download_csv_template_action_streams_valid_csv(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@housing365.com',
        ]);

        Livewire::actingAs($admin)
            ->test(ListProperties::class)
            ->callAction('download_csv_template')
            ->assertFileDownloaded('housing365-properties-import-template.csv');
    }
}
