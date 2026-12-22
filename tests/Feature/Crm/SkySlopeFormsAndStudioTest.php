<?php

namespace Tests\Feature\Crm;

use App\Crm\Transactions\Models\CrmClause;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Transactions\Models\CrmFormPacket;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Crm\Esign\Notifications\EsignRequestNotification;
use App\Core\Services\BrandLogoService;
use App\Crm\Transactions\Services\FormGenerationService;
use Database\Seeders\CrmDemoSeeder;
use Database\Seeders\CrmStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SkySlopeFormsAndStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_skyslope_form_autofill_studio_field_placement_and_sequential_multi_signer_flow(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->seed(CrmStarterSeeder::class);

        $agent = User::factory()->agent()->create();
        $tenantUser = User::factory()->tenant()->create();

        $owner = CrmContact::create([
            'contact_type' => CrmContact::TYPE_OWNER,
            'first_name' => 'Evelyn',
            'last_name' => 'Landlord',
            'email' => 'evelyn.landlord@example.com',
        ]);

        $tenant = CrmContact::create([
            'user_id' => $tenantUser->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Lucas',
            'last_name' => 'Renter',
            'email' => 'lucas.renter@example.com',
        ]);

        $property = Property::create([
            'title' => 'Harbour Plaza 902',
            'slug' => 'harbour-plaza-902',
            'address' => '902 Queens Quay W',
            'city' => 'Toronto',
            'state' => 'ON',
            'price' => 3100.00,
            'status' => 'Available',
        ]);
        $property->owners()->attach($owner->id, ['ownership_percentage' => 100, 'management_fee_percent' => 8]);

        $lease = Lease::create([
            'lease_number' => 'LSE-FORM-1',
            'property_id' => $property->id,
            'status' => Lease::STATUS_PENDING_SIGNATURE,
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'monthly_rent' => 3100.00,
            'security_deposit' => 3100.00,
        ]);
        $lease->tenants()->attach($tenant->id, ['role' => 'primary']);

        $template = CrmFormTemplate::where('code', 'RTA-STANDARD')->firstOrFail();

        $envelope = app(FormGenerationService::class)->createStudioEnvelope([
            'form_template_id' => $template->id,
            'lease_id' => $lease->id,
            'title' => 'Residential Tenancy Agreement - Harbour Plaza 902',
            'signing_mode' => 'sequential',
            'recipients' => [
                [
                    'contact_id' => $tenant->id,
                    'name' => $tenant->full_name,
                    'email' => $tenant->email,
                    'role_label' => 'Tenant',
                    'signing_order' => 1,
                ],
                [
                    'contact_id' => $owner->id,
                    'name' => $owner->full_name,
                    'email' => $owner->email,
                    'role_label' => 'Landlord',
                    'signing_order' => 2,
                ],
            ],
        ], $agent);

        $this->assertEquals(CrmEsignEnvelope::STATUS_DRAFT, $envelope->status);
        $this->assertStringContainsString('902 Queens Quay W', $envelope->rendered_html);
        $this->assertStringContainsString('Evelyn Landlord', $envelope->rendered_html);
        $this->assertStringContainsString('Lucas Renter', $envelope->rendered_html);
        $this->assertStringContainsString('3,100.00', $envelope->rendered_html);
        $this->assertNotNull($envelope->source_document_id);
        Storage::disk('local')->assertExists($envelope->sourceDocument->file_path);

        // Tenant cannot access DigiSign Studio; Agent can
        $this->actingAs($tenantUser)->get(route('crm.esign-studio.show', $envelope))->assertStatus(403);
        $this->actingAs($agent)->get(route('crm.esign-studio.show', $envelope))->assertStatus(200)
            ->assertSee('DigiSign Studio')
            ->assertSee('Evelyn Landlord');

        $signer1 = $envelope->recipients()->where('signing_order', 1)->firstOrFail();
        $signer2 = $envelope->recipients()->where('signing_order', 2)->firstOrFail();

        // Save custom placed fields in DigiSign Studio (including resized text, checkbox & custom font size)
        $this->actingAs($agent)->postJson(route('crm.esign-studio.fields.save', $envelope), [
            'email_subject' => 'Action Required: Lease for Harbour Plaza 902',
            'email_message' => "Hi there,\nPlease review the vehicle details and sign below.",
            'fields' => [
                [
                    'recipient_id' => $signer1->id,
                    'field_type' => 'signature',
                    'label' => 'Tenant Signature',
                    'page_number' => 1,
                    'x_percent' => 12,
                    'y_percent' => 78,
                    'width_percent' => 22.5,
                    'height_percent' => 4.5,
                    'font_size' => 11,
                ],
                [
                    'recipient_id' => $signer1->id,
                    'field_type' => 'text',
                    'label' => 'Vehicle Make',
                    'value' => '2024 Honda Civic',
                    'is_prefilled' => true,
                    'font_size' => 9,
                    'page_number' => 1,
                    'x_percent' => 42,
                    'y_percent' => 55,
                    'width_percent' => 15.0,
                    'height_percent' => 2.5,
                ],
                [
                    'recipient_id' => $signer1->id,
                    'field_type' => 'checkbox',
                    'label' => 'Washer Included',
                    'value' => 'checked',
                    'is_prefilled' => true,
                    'page_number' => 1,
                    'x_percent' => 20,
                    'y_percent' => 30,
                    'width_percent' => 2.5,
                    'height_percent' => 2.2,
                ],
                [
                    'recipient_id' => $signer2->id,
                    'field_type' => 'signature',
                    'label' => 'Landlord Signature',
                    'page_number' => 1,
                    'x_percent' => 60,
                    'y_percent' => 78,
                ],
            ],
        ])->assertStatus(200)->assertJson(['saved' => true, 'count' => 4]);

        $this->assertEquals('Action Required: Lease for Harbour Plaza 902', $envelope->fresh()->email_subject);
        $this->assertDatabaseHas('crm_esign_fields', [
            'envelope_id' => $envelope->id,
            'field_type' => 'text',
            'value' => '2024 Honda Civic',
            'width_percent' => 15.0,
            'height_percent' => 2.5,
            'font_size' => 9,
        ]);

        // Test updating Signers & Group/Order directly from Studio
        $this->actingAs($agent)->postJson(route('crm.esign-studio.recipients.save', $envelope), [
            'signing_mode' => 'sequential',
            'email_subject' => 'Action Required: Lease for Harbour Plaza 902',
            'email_message' => "Hi there,\nPlease review the vehicle details and sign below.",
            'recipients' => [
                [
                    'id' => $signer1->id,
                    'name' => $signer1->name,
                    'email' => $signer1->email,
                    'role_label' => 'Primary Tenant',
                    'signing_order' => 1,
                ],
                [
                    'id' => $signer2->id,
                    'name' => $signer2->name,
                    'email' => $signer2->email,
                    'role_label' => 'Property Owner',
                    'signing_order' => 2,
                ],
            ],
        ])->assertStatus(200)->assertJson(['saved' => true]);

        $this->assertEquals('Primary Tenant', $signer1->fresh()->role_label);

        // Send sequentially: notifies Signer 1 only
        $this->actingAs($agent)->post(route('crm.esign-studio.send', $envelope))
            ->assertRedirect('/crm/crm-esign-envelopes');

        $this->assertEquals('sent', $signer1->fresh()->status);
        $this->assertEquals('pending', $signer2->fresh()->status);

        // Signer 2 sees "Waiting for Previous Signer" before Signer 1 finishes
        $this->get(route('esign.sign.show', $signer2->signing_token))
            ->assertStatus(200)
            ->assertSee('Waiting for Previous Signer');

        // Signer 1 signs
        $this->get(route('esign.sign.show', $signer1->signing_token))
            ->assertStatus(200)
            ->assertSee('Next Field (3)');

        $this->post(route('esign.sign.submit', $signer1->signing_token), [
            'signature_text' => 'Lucas Renter',
            'agree_terms' => '1',
        ])->assertRedirect(route('esign.sign.show', $signer1->signing_token));

        $this->assertEquals('completed', $signer1->fresh()->status);
        $this->assertEquals('sent', $signer2->fresh()->status);
        $this->assertEquals(CrmEsignEnvelope::STATUS_VIEWED, $envelope->fresh()->status);

        // Signer 2 signs -> seals entire envelope, activates lease, generates PDF certificate
        $this->post(route('esign.sign.submit', $signer2->signing_token), [
            'signature_text' => 'Evelyn Landlord',
            'agree_terms' => '1',
        ])->assertRedirect(route('esign.sign.show', $signer2->signing_token));

        $envelope->refresh();
        $this->assertEquals(CrmEsignEnvelope::STATUS_COMPLETED, $envelope->status);
        $this->assertNotNull($envelope->document_hash);
        $this->assertNotNull($envelope->certificate_document_id);
        $this->assertEquals(Lease::STATUS_ACTIVE, $lease->fresh()->status);
        $this->assertEquals(0, $envelope->fields()->whereNull('filled_at')->count());

        Notification::assertSentOnDemandTimes(EsignRequestNotification::class, 2);
        Notification::assertSentOnDemand(EsignRequestNotification::class, function ($notification) {
            $mail = $notification->toMail(new \stdClass());

            return $mail->subject === 'Action Required: Lease for Harbour Plaza 902'
                && in_array('Please review the vehicle details and sign below.', $mail->introLines, true);
        });
    }

    public function test_pdf_library_save_as_template_cloning_clauses_and_form_packets(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('crm-vault/forms/oregon-lease.pdf', '%PDF-1.4 oregon lease');
        $this->seed(CrmStarterSeeder::class);

        $this->assertGreaterThanOrEqual(4, CrmClause::count());
        $packet = CrmFormPacket::where('name', 'Complete Residential Lease Packet')->firstOrFail();
        $this->assertCount(2, $packet->templates);

        $broker = User::factory()->broker()->create();
        $forms = app(FormGenerationService::class);

        // 1. Upload an arbitrary PDF envelope, place a token-filled text field + signature, and Save as Library Template
        $uploadedEnvelope = $forms->createStudioEnvelope([
            'title' => 'Oregon Lease Blank',
            'uploaded_pdf_path' => 'crm-vault/forms/oregon-lease.pdf',
            'recipients' => [
                ['name' => 'Draft Tenant', 'email' => 't@example.com', 'role_label' => 'Tenant', 'signing_order' => 1],
            ],
        ], $broker);

        $recId = $uploadedEnvelope->recipients->first()->id;

        $this->actingAs($broker)->postJson(route('crm.esign-studio.fields.save', $uploadedEnvelope), [
            'fields' => [
                [
                    'recipient_id' => $recId,
                    'field_type' => 'text',
                    'label' => 'Premises',
                    'value' => '{{property_address}}',
                    'is_prefilled' => true,
                    'font_size' => 10,
                    'page_number' => 1,
                    'x_percent' => 15,
                    'y_percent' => 25,
                    'width_percent' => 30,
                    'height_percent' => 3,
                ],
                [
                    'recipient_id' => $recId,
                    'field_type' => 'signature',
                    'label' => 'Tenant Signature',
                    'page_number' => 1,
                    'x_percent' => 15,
                    'y_percent' => 82,
                    'width_percent' => 22,
                    'height_percent' => 4.5,
                ],
            ],
        ])->assertStatus(200);

        $saveRes = $this->actingAs($broker)->postJson(route('crm.esign-studio.save-template', $uploadedEnvelope), [
            'name' => 'Oregon Single Family Rental Agreement',
            'category' => 'leasing',
            'description' => 'Reusable tagged Oregon lease template',
        ])->assertStatus(200)->assertJson(['saved' => true]);

        $savedTpl = CrmFormTemplate::findOrFail($saveRes->json('template_id'));
        $this->assertEquals(CrmFormTemplate::SOURCE_PDF_LIBRARY, $savedTpl->source_type);
        Storage::disk('local')->assertExists($savedTpl->pdf_path);
        $this->assertCount(2, $savedTpl->template_fields);

        // 2. Reuse saved PDF Library Template on a new Lease -> fields auto-clone & {{property_address}} auto-fills!
        $property = Property::create([
            'title' => 'Berkeley Lane Home',
            'slug' => 'berkeley-lane-home',
            'address' => '17147 SW Berkeley Ln',
            'city' => 'Beaverton',
            'state' => 'OR',
            'price' => 2495.00,
            'status' => 'Available',
        ]);

        $tenant = CrmContact::create([
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Alyssa',
            'last_name' => 'Anderson',
            'email' => 'alyssa@example.com',
        ]);

        $lease = Lease::create([
            'lease_number' => 'LSE-OR-1',
            'property_id' => $property->id,
            'status' => Lease::STATUS_PENDING_SIGNATURE,
            'start_date' => '2026-12-12',
            'monthly_rent' => 2495.00,
        ]);
        $lease->tenants()->attach($tenant->id, ['role' => 'primary']);

        $newEnvelope = $forms->createStudioEnvelope([
            'form_template_id' => $savedTpl->id,
            'lease_id' => $lease->id,
            'title' => '17147 SW Berkeley Ln Lease',
            'recipients' => [
                ['contact_id' => $tenant->id, 'name' => $tenant->full_name, 'email' => $tenant->email, 'role_label' => 'Tenant', 'signing_order' => 1],
            ],
        ], $broker);

        $this->assertCount(2, $newEnvelope->fields);
        $textField = $newEnvelope->fields->firstWhere('field_type', 'text');
        $this->assertStringContainsString('17147 SW Berkeley Ln', $textField->value);

        // 3. Launch Form Packet -> creates 2 envelopes
        $packetEnvelopes = $forms->createFromPacket($packet, [
            'lease_id' => $lease->id,
            'recipients' => [
                ['contact_id' => $tenant->id, 'name' => $tenant->full_name, 'email' => $tenant->email, 'role_label' => 'Tenant', 'signing_order' => 1],
            ],
        ], $broker);

        $this->assertCount(2, $packetEnvelopes);
    }

    public function test_digisign_studio_supports_brand_logo_placement_letterhead_and_quick_upload(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(CrmDemoSeeder::class);

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $envelope = CrmEsignEnvelope::with('recipients')->firstOrFail();
        $rec = $envelope->recipients->firstOrFail();

        $studioHtml = $this->actingAs($broker)
            ->get(route('crm.esign-studio.show', $envelope))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('data-tool="logo"', $studioHtml);
        $this->assertStringContainsString('data-tool="select"', $studioHtml);
        $this->assertStringContainsString('id="tbCopyBtn"', $studioHtml);
        $this->assertStringContainsString('id="tbPasteBtn"', $studioHtml);
        $this->assertStringContainsString('id="tbPasteExactBtn"', $studioHtml);
        $this->assertStringContainsString('id="tbDeleteSelBtn"', $studioHtml);
        $this->assertStringContainsString('id="multiFieldEditor"', $studioHtml);
        $this->assertStringContainsString('id="studioContextMenu"', $studioHtml);
        $this->assertStringContainsString('RESIDENTIAL TENANCY AGREEMENT', $studioHtml);

        $uploadRes = $this->actingAs($broker)
            ->postJson(route('crm.esign-studio.upload-logo', $envelope), [
                'name' => 'Studio Custom Seal',
                'logo_file' => UploadedFile::fake()->image('studio-seal.png', 180, 90),
            ])
            ->assertStatus(200)
            ->assertJson(['uploaded' => true]);

        $uploadedLogoUrl = $uploadRes->json('logo.url');
        $uploadedLogoId = $uploadRes->json('logo.id');
        Storage::disk('public')->assertExists($uploadRes->json('logo.path'));

        $this->actingAs($broker)
            ->postJson(route('crm.esign-studio.fields.save', $envelope), [
                'show_header_logo' => true,
                'header_logo_id' => $uploadedLogoId,
                'fields' => [
                    [
                        'recipient_id' => $rec->id,
                        'field_type' => 'logo',
                        'label' => 'Studio Custom Seal',
                        'value' => $uploadedLogoUrl,
                        'is_required' => false,
                        'is_prefilled' => true,
                        'page_number' => 1,
                        'x_percent' => 8,
                        'y_percent' => 6,
                        'width_percent' => 18,
                        'height_percent' => 7.5,
                    ],
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['saved' => true, 'count' => 1]);

        $envelope->refresh();
        $this->assertTrue((bool) ($envelope->metadata['show_header_logo'] ?? false));
        $this->assertEquals($uploadedLogoId, $envelope->metadata['header_logo_id'] ?? null);

        $signHtml = $this->get(route('esign.sign.show', $rec->signing_token))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString($uploadedLogoUrl, $signHtml);
        $this->assertEquals(5, count(app(BrandLogoService::class)->allLogos()));
    }

    public function test_unit_edit_displays_occupying_residents_and_utility_providers(): void
    {
        $this->seed(CrmDemoSeeder::class);

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $unit = CrmUnit::where('unit_number', '101')->firstOrFail();

        $html = $this->actingAs($broker)
            ->get("/crm/crm-units/{$unit->id}/edit")
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('Occupying Residents &amp; Active Lease', $html);
        $this->assertStringContainsString('Jordan Mercer', $html);
        $this->assertStringContainsString('Alex Mercer', $html);
        $this->assertStringContainsString('LSE-DEMO-101', $html);
        $this->assertStringContainsString('Utility Providers &amp; Meters', $html);
        $this->assertStringContainsString('Toronto Hydro', $html);
        $this->assertStringContainsString('Enbridge Gas', $html);

        // Verify resolvedUtilityProviders falls back cleanly to Property->details defaults when unit overrides are blank
        $property = $unit->property;
        $property->update([
            'details' => [
                'utilities_responsibility' => 'All Inclusive',
                'electricity_provider' => 'Default Hydro Corp',
                'electricity_included' => true,
            ],
        ]);
        $blankUnit = CrmUnit::create([
            'property_id' => $property->id,
            'unit_number' => '999',
            'status' => CrmUnit::STATUS_VACANT,
            'market_rent' => 2100.00,
        ]);
        $resolved = $blankUnit->fresh('property')->resolvedUtilityProviders();
        $this->assertEquals('Default Hydro Corp', $resolved['electricity_provider']);
        $this->assertTrue($resolved['electricity_included']);
    }

    public function test_completed_envelope_renders_placed_fields_signature_png_and_pdf_certificate(): void
    {
        Storage::fake('local');
        Notification::fake();

        $agent = User::factory()->agent()->create();
        $tenant = CrmContact::create([
            'first_name' => 'Jordan',
            'last_name' => 'Mercer',
            'email' => 'jordan.esign.pdf@example.test',
            'contact_type' => CrmContact::TYPE_TENANT,
        ]);

        Storage::disk('local')->put('crm-vault/forms/sample-lease.pdf', '%PDF-1.4 sample lease bytes');
        $doc = CrmDocument::create([
            'documentable_type' => CrmContact::class,
            'documentable_id' => $tenant->id,
            'uploaded_by' => $agent->id,
            'title' => 'Sample Lease PDF',
            'category' => 'contract',
            'disk' => 'local',
            'file_path' => 'crm-vault/forms/sample-lease.pdf',
            'original_name' => 'sample-lease.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 26,
            'visibility' => CrmDocument::VISIBILITY_ALL_PARTIES,
        ]);

        $envelope = app(FormGenerationService::class)->createStudioEnvelope([
            'title' => 'Lease PDF With Signature Stamp',
            'source_document_id' => $doc->id,
            'recipients' => [[
                'contact_id' => $tenant->id,
                'name' => 'Jordan Mercer',
                'email' => 'jordan.esign.pdf@example.test',
                'role_label' => 'Tenant',
                'signing_order' => 1,
            ]],
        ], $agent);

        $rec = $envelope->recipients()->firstOrFail();

        $this->actingAs($agent)->postJson(route('crm.esign-studio.fields.save', $envelope), [
            'signing_mode' => 'parallel',
            'fields' => [
                [
                    'recipient_id' => $rec->id,
                    'field_type' => 'signature',
                    'label' => 'Tenant Signature',
                    'is_required' => true,
                    'page_number' => 1,
                    'x_percent' => 12.5,
                    'y_percent' => 78.25,
                    'width_percent' => 22,
                    'height_percent' => 5.5,
                ],
                [
                    'recipient_id' => $rec->id,
                    'field_type' => 'text',
                    'label' => 'Notes',
                    'is_required' => false,
                    'page_number' => 1,
                    'x_percent' => 40,
                    'y_percent' => 78.25,
                    'width_percent' => 25,
                    'height_percent' => 4,
                ],
            ],
        ])->assertOk();

        $this->actingAs($agent)->post(route('crm.esign-studio.send', $envelope))
            ->assertRedirect('/crm/crm-esign-envelopes');

        $textField = $envelope->fields()->where('field_type', 'text')->firstOrFail();
        $pngDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $this->post(route('esign.sign.submit', $rec->signing_token), [
            'signature_text' => 'Jordan Mercer',
            'signature_data_url' => $pngDataUrl,
            'field_values' => [
                $textField->id => 'Parking Spot #P12',
            ],
            'agree_terms' => '1',
        ])->assertRedirect(route('esign.sign.show', $rec->signing_token));

        $envelope->refresh();
        $rec->refresh();
        $this->assertEquals(CrmEsignEnvelope::STATUS_COMPLETED, $envelope->status);
        $this->assertNotNull($rec->signature_image_path);

        // Completed signing page still displays the document host + stamped signature PNG & field data + Download Signed PDF button
        $completedHtml = $this->get(route('esign.sign.show', $rec->signing_token))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('All Parties Signed &amp; Sealed', $completedHtml);
        $this->assertStringContainsString('id="pdfSignContainer"', $completedHtml);
        $this->assertStringContainsString('Download Signed PDF', $completedHtml);
        $this->assertStringContainsString('pdf-lib.min.js', $completedHtml);
        $this->assertStringContainsString('"is_completed_stamp":true', $completedHtml);
        $this->assertStringContainsString('Parking Spot #P12', $completedHtml);
        $this->assertStringContainsString(
            route('esign.sign.signature-image', ['token' => $rec->signing_token, 'recipient' => $rec->id]),
            $completedHtml
        );

        // Signature PNG route returns valid PNG with nosniff
        $sigImgResponse = $this->get(route('esign.sign.signature-image', ['token' => $rec->signing_token, 'recipient' => $rec->id]));
        $sigImgResponse->assertOk();
        $sigImgResponse->assertHeader('Content-Type', 'image/png');
        $sigImgResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $sigImgResponse->getContent());

        // Certificate PDF embeds the drawn PNG image XObject & executed fields list
        $certPdf = $this->get(route('esign.sign.certificate', $rec->signing_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->streamedContent();
        $this->assertStringStartsWith('%PDF-1.4', $certPdf);
        $this->assertStringContainsString('/Subtype /Image', $certPdf);
        $this->assertStringContainsString('EXECUTED DOCUMENT FIELDS & SIGNATURES', $certPdf);
        $this->assertStringContainsString('Parking Spot #P12', $certPdf);

        // CRM table exposes View Signed Doc + Signed PDF + Certificate PDF actions
        $tableHtml = $this->actingAs($agent)->get('/crm/crm-esign-envelopes')->assertOk()->getContent();
        $this->assertStringContainsString('View Signed Doc', $tableHtml);
        $this->assertStringContainsString('Signed PDF', $tableHtml);
        $this->assertStringContainsString('Certificate PDF', $tableHtml);
    }
}
