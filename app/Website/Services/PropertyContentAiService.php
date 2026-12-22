<?php

namespace App\Website\Services;

use App\Core\Ai\GeminiClient;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Core\Support\SqlSafe;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PropertyContentAiService
{
    public function __construct(
        protected GeminiClient $gemini,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function copyTones(): array
    {
        return [
            'luxury' => 'Modern Luxury & Editorial',
            'warm_family' => 'Warm Family & Community',
            'urban_executive' => 'Urban Executive & Commuter',
            'concise_investor' => 'Direct, Fact-Forward & Scannable',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function visualScenes(): array
    {
        return [
            'twilight_exterior' => 'Architectural Twilight Exterior',
            'living_room_staging' => 'Warm Minimalist Living Room Virtual Staging',
            'kitchen_editorial' => 'Bright Chef Kitchen Architectural Detail',
            'waterfront_sunset' => 'Sunlit Balcony / Skyline Golden Hour View',
            'custom' => 'Custom Art Direction Prompt',
        ];
    }

    /**
     * Generate complete website listing copy, SEO metadata, and syndication copy for a Property.
     *
     * @return array{listing_overview: string, description: string, ad_title: string, meta_description: string, ad_description_long: string, social_caption: string, interaction_id: ?string}
     */
    public function generateListingCopy(Property $property, string $tone = 'luxury', string $focusNotes = ''): array
    {
        $toneLabel = self::copyTones()[$tone] ?? self::copyTones()['luxury'];
        $facts = $this->formatPropertyFacts($property);

        $schema = [
            'type' => 'object',
            'properties' => [
                'listing_overview' => ['type' => 'string', 'description' => 'Engaging 2-3 sentence summary displayed at the top of the property page.'],
                'description' => ['type' => 'string', 'description' => 'Rich 3-4 paragraph full website listing narrative highlighting home features, utilities, parking, and neighbourhood lifestyle.'],
                'ad_title' => ['type' => 'string', 'description' => 'Compelling syndication headline up to 90 characters.'],
                'meta_description' => ['type' => 'string', 'description' => 'Clean SEO meta description between 120 and 155 characters.'],
                'ad_description_long' => ['type' => 'string', 'description' => 'Scannable syndication copy with clean plain-text bullet highlights for Kijiji, Zillow, and Facebook Marketplace.'],
                'social_caption' => ['type' => 'string', 'description' => 'Social media caption with 3-5 relevant real estate hashtags.'],
            ],
            'required' => ['listing_overview', 'description', 'ad_title', 'meta_description', 'ad_description_long', 'social_caption'],
        ];

        $system = <<<PROMPT
You are a senior real estate copywriter for Housing365 (housing365.ca).
Tone: {$toneLabel}.
CRITICAL ACCURACY RULE: Only state facts, bedroom/bathroom counts, rent price, square footage, parking, laundry, utilities, and amenities explicitly present in the property data below. Do not invent views, transit distances, or incentives that are not provided. Do not use markdown code blocks.
PROMPT;

        $prompt = "Generate complete Housing365 listing copy & SEO fields for this property:\n\n{$facts}";
        if (trim($focusNotes) !== '') {
            $prompt .= "\n\nAdditional Marketing Focus:\n" . trim($focusNotes);
        }

        $res = $this->gemini->generateStructuredJson(
            input: $prompt,
            schema: $schema,
            systemInstruction: $system,
            generationConfig: ['thinking_level' => 'medium', 'temperature' => 0.5],
        );

        $data = $res['data'];

        return [
            'listing_overview' => trim((string) ($data['listing_overview'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'ad_title' => Str::limit(trim((string) ($data['ad_title'] ?? $property->title)), 90, ''),
            'meta_description' => Str::limit(trim((string) ($data['meta_description'] ?? '')), 160, ''),
            'ad_description_long' => trim((string) ($data['ad_description_long'] ?? '')),
            'social_caption' => trim((string) ($data['social_caption'] ?? '')),
            'interaction_id' => $res['interaction_id'],
        ];
    }

    /**
     * Generate a photorealistic architectural / staged visual with Nano Banana 3 and attach it to the Property.
     *
     * @return array{path: string, url: string, caption: string, interaction_id: ?string}
     */
    public function generatePropertyVisual(
        Property $property,
        string $sceneStyle = 'twilight_exterior',
        string $customPrompt = '',
        string $aspectRatio = '16:9',
        string $imageSize = '2K',
        bool $saveToCover = false,
    ): array {
        $allowedRatios = ['16:9', '4:3', '3:2', '1:1', '9:16'];
        $aspectRatio = in_array($aspectRatio, $allowedRatios, true) ? $aspectRatio : '16:9';
        $allowedSizes = ['1K', '2K', '4K'];
        $imageSize = in_array($imageSize, $allowedSizes, true) ? $imageSize : '2K';

        $prompt = $this->buildVisualPrompt($property, $sceneStyle, $customPrompt);

        $generated = $this->gemini->generateImage(
            input: $prompt,
            aspectRatio: $aspectRatio,
            imageSize: $imageSize,
            mimeType: 'image/jpeg',
            thinkingLevel: 'medium',
        );

        $ext = match ($generated['mime_type']) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $directory = $saveToCover ? 'properties/covers' : 'properties/gallery';
        $filename = sprintf('ai-prop-%d-%s.%s', $property->id, Str::lower(Str::random(10)), $ext);
        $path = "{$directory}/{$filename}";

        Storage::disk('public')->put($path, $generated['bytes']);

        if ($saveToCover) {
            $property->image = $path;
        } else {
            $gallery = array_values(array_filter((array) ($property->gallery ?? [])));
            if (count($gallery) >= 15) {
                array_pop($gallery);
            }
            array_unshift($gallery, $path);
            $property->gallery = $gallery;
        }
        $property->save();

        return [
            'path' => $path,
            'url' => '/storage/' . ltrim($path, '/'),
            'caption' => $generated['caption'],
            'interaction_id' => $generated['interaction_id'],
        ];
    }

    /**
     * Draft a grounded reply + triage recommendation for a website/portal Inquiry.
     *
     * @return array{subject: string, reply_body: string, internal_summary: string, suggested_stage: string, suggested_priority: string, matched_property_id: ?int, interaction_id: ?string}
     */
    public function draftInquiryReply(
        Inquiry $inquiry,
        string $tone = 'helpful',
        string $customInstructions = '',
        ?Property $matchedProperty = null,
    ): array {
        $property = $matchedProperty ?: $this->matchPropertyForInquiry($inquiry);
        $validStages = array_keys(Inquiry::getStagesForType($inquiry->lead_type));
        $validPriorities = array_keys(Inquiry::priorities());

        $inventoryContext = '';
        if ($property) {
            $inventoryContext = "Matched Property Listing:\n"
                . $this->formatPropertyFacts($property)
                . "\nListing URL: " . route('properties.show', $property->slug)
                . "\nApply Online URL: " . route('properties.apply', $property->slug);
        } elseif (filled($inquiry->city)) {
            $cityMatches = SqlSafe::whereLike(
                Property::where('status', 'Available'),
                'city',
                (string) $inquiry->city
            )->limit(3)->get();

            if ($cityMatches->isNotEmpty()) {
                $lines = ["Available Properties in {$inquiry->city}:"];
                foreach ($cityMatches as $item) {
                    $lines[] = "- {$item->title} ({$item->bedrooms} BR / {$item->bathrooms} BA, \${$item->price}/{$item->price_frequency}): " . route('properties.show', $item->slug);
                }
                $inventoryContext = implode("\n", $lines);
            }
        }

        $schema = [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string'],
                'reply_body' => ['type' => 'string'],
                'internal_summary' => ['type' => 'string', 'description' => '1-sentence internal CRM summary of lead intent and urgency.'],
                'suggested_stage' => ['type' => 'string', 'enum' => $validStages],
                'suggested_priority' => ['type' => 'string', 'enum' => $validPriorities],
            ],
            'required' => ['subject', 'reply_body', 'internal_summary', 'suggested_stage', 'suggested_priority'],
        ];

        $system = <<<PROMPT
You are the Housing365 Leasing & Client Care AI Assistant. Draft a helpful, accurate response to a public website or portal lead inquiry, and recommend the right pipeline stage and priority.
Tone: {$tone}.
Only quote property prices, bedroom counts, utilities, or application links explicitly shown in the matched inventory context below. Invite renters to schedule a viewing or apply online when relevant.
PROMPT;

        $inquiryContext = implode("\n", array_filter([
            "Lead Name: {$inquiry->name}",
            "Lead Type: {$inquiry->lead_type}",
            "Email: {$inquiry->email}",
            $inquiry->phone ? "Phone: {$inquiry->phone}" : null,
            $inquiry->city ? "City: {$inquiry->city}" : null,
            $inquiry->budget ? "Budget: {$inquiry->budget}" : null,
            $inquiry->service_type ? "Service Type: {$inquiry->service_type}" : null,
            $inquiry->subject ? "Subject: {$inquiry->subject}" : null,
            'Message: ' . trim((string) $inquiry->message),
            $inventoryContext !== '' ? "\n{$inventoryContext}" : "\nNo specific matching listing found yet; offer personalized options.",
            trim($customInstructions) !== '' ? "\nStaff Instructions: " . trim($customInstructions) : null,
        ]));

        $res = $this->gemini->generateStructuredJson(
            input: $inquiryContext,
            schema: $schema,
            systemInstruction: $system,
            generationConfig: ['thinking_level' => 'medium', 'temperature' => 0.35],
        );

        $data = $res['data'];
        $stage = in_array($data['suggested_stage'] ?? '', $validStages, true)
            ? (string) $data['suggested_stage']
            : (string) $inquiry->stage;
        $priority = in_array($data['suggested_priority'] ?? '', $validPriorities, true)
            ? (string) $data['suggested_priority']
            : (string) $inquiry->priority;

        return [
            'subject' => trim((string) ($data['subject'] ?? ('Re: ' . ($inquiry->subject ?: 'Your Housing365 Inquiry')))),
            'reply_body' => trim((string) ($data['reply_body'] ?? '')),
            'internal_summary' => trim((string) ($data['internal_summary'] ?? '')),
            'suggested_stage' => $stage,
            'suggested_priority' => $priority,
            'matched_property_id' => $property?->id,
            'interaction_id' => $res['interaction_id'],
        ];
    }

    /**
     * Answer a public visitor's question about a specific property listing concisely and accurately.
     *
     * @return array{answer: string, interaction_id: ?string}
     */
    public function answerPublicPropertyQuestion(
        Property $property,
        string $question,
        ?string $previousInteractionId = null,
    ): array {
        $facts = $this->formatPropertyFacts($property);
        $applyUrl = route('properties.apply', $property->slug);

        $system = <<<PROMPT
You are Housing365's friendly, truthful Property Concierge answering a prospective tenant's question on a public rental listing page.
Rules:
1. Answer concisely (2-5 sentences max) using ONLY the verified property facts below.
2. Never reveal internal/private owner names, owner emails, tenant contact details, insurance policy numbers, or management fees (none are provided).
3. If the answer isn't explicitly in the facts, say you don't have that detail listed on file and invite the visitor to book a tour or send an inquiry right on the page.
4. Mention the online rental application ({$applyUrl}) only when the visitor asks about applying or next steps.
PROMPT;

        $prompt = "Property Details:\n{$facts}\n\nVisitor Question:\n" . trim($question);

        $res = $this->gemini->generateText(
            input: $prompt,
            systemInstruction: $system,
            previousInteractionId: $previousInteractionId,
            generationConfig: ['thinking_level' => 'low', 'temperature' => 0.25],
        );

        return [
            'answer' => $res['text'],
            'interaction_id' => $res['interaction_id'],
        ];
    }

    /**
     * Answer a signed-in Tenant or Owner portal user's question strictly scoped to their own linked records.
     *
     * @return array{answer: string, interaction_id: ?string}
     */
    public function answerPortalInquiry(
        User $user,
        string $question,
        ?string $previousInteractionId = null,
    ): array {
        $contact = $user->contact;
        $contextLines = [
            "Portal User: {$user->name} (Role: {$user->role})",
        ];

        if (! $contact) {
            $contextLines[] = 'Linked Records: No lease, property, or invoice records are linked to this portal account yet.';
        } elseif ($user->isOwner()) {
            $owned = $contact->ownedProperties()->get(['properties.id', 'title', 'address', 'city', 'status', 'price']);
            $contextLines[] = 'Owned Properties (' . $owned->count() . '):';
            foreach ($owned as $prop) {
                $contextLines[] = "- {$prop->title} ({$prop->address}, {$prop->city}) — Status: {$prop->status}, Target Rent: \${$prop->price}";
            }

            $statements = $contact->ownerStatements()->where('status', '!=', 'draft')->latest('period_end')->limit(3)->get();
            if ($statements->isNotEmpty()) {
                $contextLines[] = 'Published Owner Statements:';
                foreach ($statements as $st) {
                    $contextLines[] = "- {$st->statement_number} ({$st->period_start?->format('M Y')}): Net Payout \${$st->net_payout}, Status: {$st->status}";
                }
            }
        } else {
            $leases = $contact->leases()->with(['property:id,title,address,city', 'unit:id,unit_number'])->latest('start_date')->limit(3)->get();
            $contextLines[] = 'Tenant Leases (' . $leases->count() . '):';
            foreach ($leases as $lease) {
                /** @var Lease $lease */
                $unitStr = $lease->unit ? "Unit {$lease->unit->unit_number}" : 'Unit N/A';
                $propStr = $lease->property?->title ?? 'Property';
                $contextLines[] = "- {$lease->lease_number} ({$propStr}, {$unitStr}): Status {$lease->status}, Rent \${$lease->monthly_rent}/mo, Term {$lease->start_date?->format('Y-m-d')} to {$lease->end_date?->format('Y-m-d')}";
            }

            $balanceDue = (float) CrmInvoice::where('contact_id', $contact->id)
                ->where('direction', CrmInvoice::DIRECTION_RECEIVABLE)
                ->whereIn('status', [CrmInvoice::STATUS_OPEN, CrmInvoice::STATUS_PARTIAL, CrmInvoice::STATUS_OVERDUE])
                ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as balance')
                ->value('balance');
            $contextLines[] = 'Current Open Balance Due: $' . number_format($balanceDue, 2);

            $leaseIds = $leases->pluck('id');
            $openTickets = WorkOrder::where(function ($q) use ($contact, $leaseIds): void {
                $q->where('requested_by_contact_id', $contact->id);
                if ($leaseIds->isNotEmpty()) {
                    $q->orWhereIn('lease_id', $leaseIds);
                }
            })
                ->whereNotIn('status', [WorkOrder::STATUS_COMPLETED, WorkOrder::STATUS_CANCELLED])
                ->limit(5)
                ->get(['ticket_number', 'title', 'status', 'priority']);
            if ($openTickets->isNotEmpty()) {
                $contextLines[] = 'Open Maintenance Tickets:';
                foreach ($openTickets as $wo) {
                    $contextLines[] = "- {$wo->ticket_number}: {$wo->title} ({$wo->status}, {$wo->priority})";
                }
            }
        }

        $system = <<<'PROMPT'
You are the Housing365 Resident & Owner Portal AI Assistant.
Answer clearly and concisely (2-5 sentences) using ONLY the authenticated user's scoped account records provided below.
Never fabricate invoice amounts, lease dates, or legal guarantees. If the request needs human action (such as dispatching a contractor, payment dispute, or lease change), advise them to submit a message directly via "+ Message Management" right on this page.
PROMPT;

        $prompt = implode("\n", $contextLines) . "\n\nUser Question:\n" . trim($question);

        $res = $this->gemini->generateText(
            input: $prompt,
            systemInstruction: $system,
            previousInteractionId: $previousInteractionId,
            generationConfig: ['thinking_level' => 'low', 'temperature' => 0.25],
        );

        return [
            'answer' => $res['text'],
            'interaction_id' => $res['interaction_id'],
        ];
    }

    protected function formatPropertyFacts(Property $property): string
    {
        $details = (array) ($property->details ?? []);
        $amenities = implode(', ', array_filter((array) ($property->amenities ?? [])));

        $lines = [
            "Title: {$property->title}",
            "Type: {$property->property_type}",
            "Status: {$property->status}",
            "Rent: \${$property->price} / " . ($property->price_frequency ?? 'month'),
            "Location: {$property->address}, {$property->city}, {$property->state} {$property->postal_code} ({$property->country})",
            "Layout: {$property->bedrooms} Bedrooms, {$property->bathrooms} Bathrooms" . ($property->sqft ? ", {$property->sqft} sq ft" : ''),
        ];

        if ($amenities !== '') {
            $lines[] = "Amenities: {$amenities}";
        }

        $safeKeys = [
            'neighbourhood' => 'Neighbourhood',
            'intersection' => 'Major Intersection',
            'associated_building' => 'Building',
            'furnished' => 'Furnished',
            'view' => 'View / Outlook',
            'balcony_type' => 'Balcony',
            'parking_spaces' => 'Parking Spaces',
            'parking_details' => 'Parking Details',
            'laundry_type' => 'Laundry',
            'heating_ac_unit' => 'Heating & AC',
            'utilities_responsibility' => 'Utilities Responsibility',
            'heat_included' => 'Heat Included',
            'water_included' => 'Water Included',
            'ac_included' => 'A/C Included',
            'electricity_included' => 'Electricity Included',
            'internet_included' => 'Internet Included',
            'lease_term' => 'Lease Term',
            'available_date' => 'Available Date',
            'pet_policy' => 'Pet Policy',
            'incentives' => 'Move-in Incentives',
            'tenant_insurance_required' => 'Tenant Insurance Required',
        ];

        foreach ($safeKeys as $key => $label) {
            if (! array_key_exists($key, $details) || $details[$key] === null || $details[$key] === '') {
                continue;
            }
            $val = is_bool($details[$key]) ? ($details[$key] ? 'Yes' : 'No') : (string) $details[$key];
            $lines[] = "{$label}: {$val}";
        }

        if (filled($property->description)) {
            $lines[] = 'Existing Notes/Description: ' . Str::limit(strip_tags((string) $property->description), 900);
        }

        return implode("\n", $lines);
    }

    protected function buildVisualPrompt(Property $property, string $sceneStyle, string $customPrompt): string
    {
        if ($sceneStyle === 'custom' && trim($customPrompt) !== '') {
            return trim($customPrompt) . ' Architectural real estate photography style, clean natural lighting, high resolution, no text or watermarks.';
        }

        $details = (array) ($property->details ?? []);
        $location = trim("{$property->city}, {$property->state}");
        $view = filled($details['view'] ?? null) ? " featuring {$details['view']}" : '';
        $type = $property->property_type ?: 'Residential Property';

        $sceneDesc = match ($sceneStyle) {
            'living_room_staging' => "Virtually staged contemporary open-concept living room inside a {$property->bedrooms}-bedroom {$type} in {$location}{$view}. Floor-to-ceiling windows with soft daylight, warm oak hardwood floors, tailored minimalist sofa, architectural interior design magazine photography.",
            'kitchen_editorial' => "High-end modern kitchen inside a {$type} in {$location}. Quartz waterfall island, integrated stainless appliances, warm architectural pendant lighting, crisp editorial real estate photography.",
            'waterfront_sunset' => "Sunlit private balcony and indoor-outdoor seating vignette of a {$type} in {$location}{$view} at golden hour, warm ambient glow, architectural photography.",
            default => "Architectural twilight exterior photograph of a luxury modern {$type} residence in {$location}{$view}. Warm interior window glow against a serene deep blue dusk sky, clean architectural lines, ultra-sharp editorial real estate photography.",
        };

        if (trim($customPrompt) !== '') {
            $sceneDesc .= ' ' . trim($customPrompt);
        }

        return $sceneDesc . ' Photorealistic, high-end architectural digest aesthetic, no people, no text, no watermarks.';
    }

    protected function matchPropertyForInquiry(Inquiry $inquiry): ?Property
    {
        $haystack = ($inquiry->subject ?? '') . "\n" . ($inquiry->message ?? '');
        if (preg_match('/\(ID:\s*(\d+)\)/i', $haystack, $m)) {
            $found = Property::find((int) $m[1]);
            if ($found) {
                return $found;
            }
        }
        if (preg_match('/H365-(\d+)/i', $haystack, $m)) {
            $found = Property::find(max(0, (int) $m[1] - 1000));
            if ($found) {
                return $found;
            }
        }

        if (filled($inquiry->subject)) {
            $cleanSubject = trim(preg_replace('/^(Inquiry for|Tour Request:.*?for)\s+/i', '', (string) $inquiry->subject));
            $cleanSubject = trim(preg_replace('/\s*\(ID:\s*\d+\)\s*$/i', '', $cleanSubject));
            if ($cleanSubject !== '') {
                $byTitle = SqlSafe::whereLike(Property::query(), 'title', Str::limit($cleanSubject, 60, ''))->first();
                if ($byTitle) {
                    return $byTitle;
                }
            }
        }

        return null;
    }
}
