<?php

namespace Tests\Feature\Crm;

use App\Crm\Mailbox\Filament\Pages\MailboxPage;
use App\Portal\Filament\Pages\PortalMailboxPage;
use App\Cms\Filament\Resources\Inquiries\Pages\EditInquiry;
use App\Cms\Filament\Resources\Properties\Pages\EditProperty;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Core\Ai\GeminiClient;
use Database\Seeders\CrmDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class GeminiAiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function configureFakeGeminiKey(): void
    {
        config()->set('services.gemini.key', 'test-gemini-key-123');
        config()->set('services.gemini.text_model', 'gemini-4-hydrogen');
        config()->set('services.gemini.image_model', 'gemini-nano-banana-3');
    }

    public function test_gemini_client_requires_api_key_and_parses_interactions_api(): void
    {
        config()->set('services.gemini.key', '');

        $client = app(GeminiClient::class);
        $this->assertFalse($client->isConfigured());

        $caught = false;
        try {
            $client->generateText('Hello');
        } catch (RuntimeException $e) {
            $caught = str_contains($e->getMessage(), 'GEMINI_API_KEY');
        }
        $this->assertTrue($caught);

        $this->configureFakeGeminiKey();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'int_abc123',
                'status' => 'completed',
                'steps' => [
                    ['type' => 'thought', 'summary' => [['type' => 'text', 'text' => 'Thinking']]],
                    ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => '{"ok":true,"note":"Verified"}']]],
                ],
            ], 200),
        ]);

        $res = $client->generateStructuredJson(
            input: 'Check status',
            schema: [
                'type' => 'object',
                'properties' => [
                    'ok' => ['type' => 'boolean'],
                    'note' => ['type' => 'string'],
                ],
            ],
            systemInstruction: 'Return JSON only.',
        );

        $this->assertSame('int_abc123', $res['interaction_id']);
        $this->assertTrue($res['data']['ok']);
        $this->assertSame('Verified', $res['data']['note']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://generativelanguage.googleapis.com/v1/interactions'
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key-123')
                && $request['model'] === 'gemini-4-hydrogen'
                && ($request['response_format']['mime_type'] ?? null) === 'application/json';
        });
    }

    public function test_mailbox_ai_summarize_and_draft_reply_and_compose_work_without_auto_sending(): void
    {
        $this->seed(CrmDemoSeeder::class);
        $this->configureFakeGeminiKey();

        $broker = User::where('email', 'broker@housing365.com')->firstOrFail();
        $thread = CrmMailThread::with('messages')->latest('id')->firstOrFail();
        $initialMsgCount = $thread->messages()->count();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::sequence()
                ->push([
                    'id' => 'int_sum_01',
                    'status' => 'completed',
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => json_encode([
                                'summary' => 'Tenant reported a dripping kitchen faucet and asked for technician timing.',
                                'sentiment' => 'urgent',
                                'key_points' => ['Kitchen faucet leak active', 'Tenant granted access permission'],
                                'recommended_next_action' => 'create_work_order',
                                'action_reason' => 'Active plumbing leak needs a linked maintenance work order.',
                            ]),
                        ]],
                    ]],
                ], 200)
                ->push([
                    'id' => 'int_draft_02',
                    'status' => 'completed',
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => json_encode([
                                'subject_suggestion' => 'Re: ' . $thread->subject,
                                'draft_body' => "Hi there,\n\nWe have logged your plumbing request and scheduled a technician for Tuesday at 10:00 AM.\n\nBest regards,\nHousing365 Team",
                            ]),
                        ]],
                    ]],
                ], 200)
                ->push([
                    'id' => 'int_compose_03',
                    'status' => 'completed',
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => json_encode([
                                'subject' => 'Upcoming Move-In Welcome & Key Pickup',
                                'body' => "Hello,\n\nWelcome to Housing365! Here is your move-in checklist and portal login guide.\n\nWarm regards,\nHousing365 Team",
                            ]),
                        ]],
                    ]],
                ], 200),
        ]);

        $this->actingAs($broker);

        Livewire::test(MailboxPage::class, ['selectedThreadId' => $thread->id])
            ->call('summarizeSelectedThread')
            ->assertSet('aiInteractionId', 'int_sum_01')
            ->assertSet('aiSummary.sentiment', 'urgent')
            ->assertSet('aiSummary.recommended_next_action', 'create_work_order')
            ->set('aiTone', 'dispatch')
            ->set('aiInstructions', 'Confirm Tuesday 10 AM arrival')
            ->call('draftReplyWithAi')
            ->assertSet('aiInteractionId', 'int_draft_02')
            ->assertSet('replyBody', "Hi there,\n\nWe have logged your plumbing request and scheduled a technician for Tuesday at 10:00 AM.\n\nBest regards,\nHousing365 Team")
            ->call('openCompose')
            ->set('composeAiInstructions', 'Send move-in checklist and key pickup details')
            ->call('draftComposeWithAi')
            ->assertSet('composeSubject', 'Upcoming Move-In Welcome & Key Pickup')
            ->assertSet('composeBody', "Hello,\n\nWelcome to Housing365! Here is your move-in checklist and portal login guide.\n\nWarm regards,\nHousing365 Team");

        // AI drafting must NOT auto-send outbound email until staff clicks Send
        $this->assertSame($initialMsgCount, $thread->fresh()->messages()->count());
    }

    public function test_edit_property_generates_listing_copy_and_nano_banana_3_visual(): void
    {
        $this->seed(CrmDemoSeeder::class);
        $this->configureFakeGeminiKey();
        Storage::fake('public');

        $admin = User::where('email', 'broker@housing365.com')->firstOrFail();
        $property = Property::create([
            'title' => 'Harbourview Executive Suite',
            'slug' => 'harbourview-executive-suite',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 2950,
            'price_frequency' => 'month',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'sqft' => 980,
            'address' => '250 Queens Quay West, Unit 1404',
            'city' => 'Toronto',
            'state' => 'ON',
            'country' => 'CA',
            'postal_code' => 'M5J 2N8',
            'amenities' => ['Balcony', 'In-Suite Laundry', 'Gym'],
            'details' => [
                'utilities_responsibility' => 'Water & Heat Included',
                'parking_spaces' => 1,
            ],
        ]);

        // Tiny valid JPEG bytes (just dummy binary payload for storage assertion)
        $fakeImageBytes = base64_encode("\xFF\xD8\xFF\xE0FAKEJPEGDATA");

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'int_copy_01',
                'status' => 'completed',
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'listing_overview' => 'Sun-drenched 2-bedroom waterfront suite at 250 Queens Quay West with heat, water, and 1 parking stall included.',
                            'description' => "Welcome to Harbourview Executive Suite.\n\nFeaturing 980 sq ft across 2 bedrooms and 2 full baths with in-suite laundry and balcony.",
                            'ad_title' => '2BR Waterfront Condo w/ Parking | Queens Quay W',
                            'meta_description' => 'Lease a 2BR/2BA Harbourfront condo at 250 Queens Quay West in Toronto for $2,950/mo with parking, heat, and water included.',
                            'ad_description_long' => "• 2 Bed / 2 Bath (980 sqft)\n• Heat & Water Included\n• 1 Underground Parking Space",
                            'social_caption' => 'Now leasing on Toronto Waterfront! #Housing365 #TorontoRentals',
                        ]),
                    ]],
                ]],
            ], 200),
            'https://generativelanguage.googleapis.com/v1beta/interactions' => Http::response([
                'id' => 'int_img_01',
                'status' => 'completed',
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [
                        ['type' => 'text', 'text' => 'Generated sunlit minimalist condo living room image.'],
                        ['type' => 'image', 'mime_type' => 'image/jpeg', 'data' => $fakeImageBytes],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditProperty::class, ['record' => $property->getKey()])
            ->callAction('ai_generate_copy', [
                'tone' => 'luxury',
                'focus_notes' => 'Highlight waterfront lifestyle',
            ])
            ->callAction('ai_generate_visual', [
                'scene_style' => 'living_room_staging',
                'aspect_ratio' => '16:9',
                'image_size' => '2K',
                'save_to_cover' => false,
            ]);

        $fresh = $property->fresh();
        $this->assertStringContainsString('Harbourview Executive Suite', (string) $fresh->description);
        $this->assertSame('2BR Waterfront Condo w/ Parking | Queens Quay W', $fresh->details['ad_title'] ?? null);
        $this->assertNotEmpty($fresh->gallery);
        Storage::disk('public')->assertExists($fresh->gallery[0]);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://generativelanguage.googleapis.com/v1beta/interactions') {
                return false;
            }

            return $request['model'] === 'gemini-nano-banana-3'
                && ($request['response_modalities'] ?? []) === ['text', 'image']
                && ! isset($request['generation_config']['max_output_tokens'])
                && ($request['response_format']['image_size'] ?? null) === '2K';
        });
    }

    public function test_inquiry_ai_draft_reply_and_public_property_qa_protect_private_fields(): void
    {
        $this->seed(CrmDemoSeeder::class);
        $this->configureFakeGeminiKey();

        $admin = User::where('email', 'broker@housing365.com')->firstOrFail();

        $property = Property::create([
            'title' => 'Yorkville Residence 502',
            'slug' => 'yorkville-residence-502',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 3100,
            'price_frequency' => 'month',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'address' => '100 Cumberland St',
            'city' => 'Toronto',
            'state' => 'ON',
            'country' => 'CA',
            'details' => [
                'heat_included' => true,
                'water_included' => true,
                'parking_spaces' => 1,
                'unit_owner_name' => 'TOP SECRET OWNER LLC',
                'insurance_policy_number' => 'SECRET-POL-999',
            ],
        ]);

        $inquiry = Inquiry::create([
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.com',
            'lead_type' => 'tenant',
            'stage' => 'new',
            'priority' => 'normal',
            'city' => 'Toronto',
            'subject' => 'Inquiry for Yorkville Residence 502 (ID: ' . $property->id . ')',
            'message' => 'Is heat and parking included, and can I book a viewing this weekend?',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::sequence()
                ->push([
                    'id' => 'int_inq_01',
                    'status' => 'completed',
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => json_encode([
                                'subject' => 'Re: Yorkville Residence 502 Viewing & Details',
                                'reply_body' => "Hi Maya,\n\nYes, heat, water, and 1 parking space are included at \$3,100/month. You can book a tour or apply online.",
                                'internal_summary' => 'Qualified renter asking about utilities, parking, and weekend viewing.',
                                'suggested_stage' => 'contact_made',
                                'suggested_priority' => 'high',
                            ]),
                        ]],
                    ]],
                ], 200)
                ->push([
                    'id' => 'int_pub_01',
                    'status' => 'completed',
                    'steps' => [[
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => 'Yes, heat, water, and 1 parking space are included in the $3,100/month rent.',
                        ]],
                    ]],
                ], 200),
        ]);

        // 1. Admin Inquiry AI Draft & Triage + Mailbox Sync
        $this->actingAs($admin);

        Livewire::test(EditInquiry::class, ['record' => $inquiry->getKey()])
            ->callAction('aiDraftReply', [
                'tone' => 'tour_invite',
                'apply_triage' => true,
                'send_via_mailbox' => true,
            ]);

        $freshInquiry = $inquiry->fresh();
        $this->assertSame('contact_made', $freshInquiry->stage);
        $this->assertSame('high', $freshInquiry->priority);
        $this->assertSame(1, $freshInquiry->notes()->count());
        $this->assertStringContainsString('[Gemini AI Draft Reply]', (string) $freshInquiry->notes()->first()->note);
        $this->assertDatabaseHas('crm_mail_threads', [
            'participant_email' => 'maya.lin@example.com',
            'property_id' => $property->id,
        ]);

        $this->flushSession();

        // 2. Public Property Q&A endpoint
        $resp = $this->postJson(route('properties.ask-ai', $property->slug), [
            'question' => 'Are utilities and parking included?',
        ]);

        $resp->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'interaction_id' => 'int_pub_01',
            ]);

        // Ensure private owner/insurance fields never entered the public Gemini prompt
        Http::assertSent(function ($request) {
            if (! is_string($request['input'] ?? null)) {
                return false;
            }
            if (! str_contains($request['input'], 'Yorkville Residence 502')) {
                return false;
            }

            return ! str_contains($request['input'], 'TOP SECRET OWNER LLC')
                && ! str_contains($request['input'], 'SECRET-POL-999');
        });
    }

    public function test_portal_ai_concierge_strictly_scopes_to_authenticated_tenant(): void
    {
        $this->configureFakeGeminiKey();

        $tenantA = User::factory()->tenant()->create(['name' => 'Alice Tenant']);
        $tenantB = User::factory()->tenant()->create(['name' => 'Bob SecretTenant']);

        $contactA = CrmContact::create([
            'user_id' => $tenantA->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Alice',
            'last_name' => 'Tenant',
            'email' => $tenantA->email,
        ]);
        $contactB = CrmContact::create([
            'user_id' => $tenantB->id,
            'contact_type' => CrmContact::TYPE_TENANT,
            'first_name' => 'Bob',
            'last_name' => 'SecretTenant',
            'email' => $tenantB->email,
        ]);

        $prop = Property::create([
            'title' => 'Harbour Tower',
            'slug' => 'harbour-tower-ai',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 2500,
            'price_frequency' => 'month',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'address' => '10 Harbour St',
            'city' => 'Toronto',
            'state' => 'ON',
            'country' => 'CA',
        ]);

        $leaseA = Lease::create([
            'lease_number' => 'LSE-ALICE-01',
            'property_id' => $prop->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(11),
            'monthly_rent' => 2400,
        ]);
        $leaseA->tenants()->attach($contactA->id, ['role' => 'primary']);

        $leaseB = Lease::create([
            'lease_number' => 'LSE-BOB-SECRET',
            'property_id' => $prop->id,
            'status' => Lease::STATUS_ACTIVE,
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(11),
            'monthly_rent' => 5900,
        ]);
        $leaseB->tenants()->attach($contactB->id, ['role' => 'primary']);

        CrmInvoice::create([
            'invoice_number' => 'INV-ALICE-01',
            'property_id' => $prop->id,
            'contact_id' => $contactA->id,
            'lease_id' => $leaseA->id,
            'direction' => CrmInvoice::DIRECTION_RECEIVABLE,
            'category' => 'rent',
            'description' => 'Monthly Rent',
            'status' => CrmInvoice::STATUS_OPEN,
            'issue_date' => now(),
            'due_date' => now()->addDays(5),
            'subtotal' => 2400,
            'total_amount' => 2400,
            'amount_paid' => 0,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'int_portal_01',
                'status' => 'completed',
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => 'Your active lease LSE-ALICE-01 has an open balance due of $2,400.00.',
                    ]],
                ]],
            ], 200),
        ]);

        $this->actingAs($tenantA);

        Livewire::test(PortalMailboxPage::class)
            ->set('portalAiQuestion', 'What is my lease number and current balance due?')
            ->call('askPortalAi')
            ->assertSet('portalAiInteractionId', 'int_portal_01')
            ->assertSee('LSE-ALICE-01');

        Http::assertSent(function ($request) {
            $input = (string) ($request['input'] ?? '');

            return str_contains($input, 'LSE-ALICE-01')
                && ! str_contains($input, 'LSE-BOB-SECRET')
                && ! str_contains($input, '5900');
        });
    }
}
