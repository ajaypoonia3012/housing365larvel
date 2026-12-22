<?php

namespace App\Core\Ai;

use App\Cms\Models\BlogPost;
use App\Cms\Models\BlogTopic;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ClaudeBlogService
{
    protected ?string $apiKey;
    protected string $model;
    protected string $version;
    protected int $maxTokens;

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.key');
        $this->model = config('services.anthropic.model', 'claude-sonnet-5-5');
        $this->version = config('services.anthropic.version', '2023-06-01');
        $this->maxTokens = (int) config('services.anthropic.max_tokens', 4000);
    }

    /**
     * Generate a complete blog post structure for a given topic.
     *
     * @param string $topic
     * @param array $options
     * @return array
     */
    public function generate(string $topic, array $options = []): array
    {
        if (empty($this->apiKey)) {
            // Check if mock fallback is permitted for offline testing
            if (!empty($options['allow_mock'])) {
                return $this->generateMockPost($topic);
            }

            throw new RuntimeException("Anthropic API key is not configured. Please add ANTHROPIC_API_KEY to your .env file.");
        }

        $systemPrompt = <<<PROMPT
You are an authoritative Canadian real estate, tenancy law, and property management editorial expert writing for Housing365 (housing365.ca).
Housing365 is a premier full-service leasing and property management company operating across Canada (Toronto, Ottawa, Vancouver, Montreal, Calgary) and major US metropolitan markets, headquartered in Toronto, Ontario.

Target Audience:
- Ontario, Canada tenants and landlords
- Newcomers to Canada and international students navigating the rental market
- Independent residential landlords and property owners seeking best practices

Subject Matter Expertise:
- Ontario Residential Tenancies Act (RTA)
- Landlord and Tenant Board (LTB) procedures, forms, and hearing timelines
- Ontario standard lease agreements and legal clauses
- Legal rent increase guidelines and exemptions
- Tenant screening best practices, credit checks, and employment verification
- Tenant rights, privacy rules, and right-of-entry notice requirements
- Maintenance, repairs, seasonal winterizing, and heating bylaws
- Landlord insurance vs. tenant insurance requirements

Output Requirements:
Return a STRICT JSON OBJECT ONLY. Do NOT include markdown code blocks, conversational introductions, or commentary.
The JSON object must have EXACTLY the following structure:
{
  "title": "A compelling, clear, SEO-optimized title tailored to Ontario renters or landlords",
  "slug": "url-friendly-lowercase-slug-without-special-characters",
  "meta_description": "Punchy SEO meta description strictly between 120 and 155 characters",
  "excerpt": "Engaging 2-sentence teaser summary highlighting practical value",
  "body": "Comprehensive, deep, well-researched article in clean HTML (using <h2>, <h3>, <p>, <ul>, <li>, <blockquote>, <strong>). Must be 900+ words with practical tips, real-life Ontario scenarios, and actionable advice.",
  "tags": ["Ontario RTA", "Toronto Rentals", "Tenant Rights", "Landlord Tips"],
  "linkedin_caption": "High-engagement LinkedIn post text (150-250 words) with key bullet takeaways, 3-5 hashtags (e.g. #Housing365 #OntarioRentals #TorontoRealEstate #PropertyManagement), and a call to read the full guide on Housing365."
}
PROMPT;

        $userPrompt = "Write an authoritative, high-value, practical blog post on the following topic:\n\"{$topic}\"";

        $response = Http::timeout(120)
            ->retry(3, 1000, throw: false)
            ->withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => $this->version,
                'content-type' => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model,
                'max_tokens' => $this->maxTokens,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (!$response->successful()) {
            $errorMessage = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Anthropic API Error ({$response->status()}): {$errorMessage}");
        }

        $rawText = $response->json('content.0.text') ?? '';

        return $this->parseClaudeResponse($rawText, $topic);
    }

    /**
     * Parse and validate Claude's JSON response.
     */
    protected function parseClaudeResponse(string $rawText, string $fallbackTopic): array
    {
        // Strip code fence wrappers if present
        $cleaned = trim($rawText);
        if (str_starts_with($cleaned, '```json')) {
            $cleaned = substr($cleaned, 7);
        } elseif (str_starts_with($cleaned, '```')) {
            $cleaned = substr($cleaned, 3);
        }
        if (str_ends_with($cleaned, '```')) {
            $cleaned = substr($cleaned, 0, -3);
        }
        $cleaned = trim($cleaned);

        $decoded = json_decode($cleaned, true);

        if (!is_array($decoded) || empty($decoded['title']) || empty($decoded['body'])) {
            // Attempt regex extraction if there was surrounding text
            if (preg_match('/\{[\s\S]*\}/', $cleaned, $matches)) {
                $decoded = json_decode($matches[0], true);
            }
        }

        if (!is_array($decoded) || empty($decoded['title']) || empty($decoded['body'])) {
            throw new RuntimeException("Failed to decode valid blog post JSON from Claude. Raw response snippet: " . Str::limit($rawText, 300));
        }

        // Ensure unique slug
        $baseSlug = Str::slug($decoded['slug'] ?? $decoded['title']);
        $uniqueSlug = $this->ensureUniqueSlug($baseSlug);

        return [
            'title' => trim($decoded['title']),
            'slug' => $uniqueSlug,
            'meta_description' => Str::limit(trim($decoded['meta_description'] ?? ''), 155),
            'excerpt' => trim($decoded['excerpt'] ?? ''),
            'body' => trim($decoded['body']),
            'tags' => array_values(array_filter((array) ($decoded['tags'] ?? []))),
            'linkedin_caption' => trim($decoded['linkedin_caption'] ?? ''),
        ];
    }

    /**
     * Ensure slug is unique in blog_posts table.
     */
    protected function ensureUniqueSlug(string $slug): string
    {
        $original = $slug;
        $count = 1;

        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = "{$original}-{$count}";
            $count++;
        }

        return $slug;
    }

    /**
     * Generate realistic mock data when testing offline without an API key.
     */
    public function generateMockPost(string $topic): array
    {
        $baseSlug = Str::slug($topic);
        $uniqueSlug = $this->ensureUniqueSlug($baseSlug);

        return [
            'title' => $topic,
            'slug' => $uniqueSlug,
            'meta_description' => Str::limit("Complete Ontario rental guide covering {$topic}. Essential insights for tenants and landlords from Housing365.", 155, ''),
            'excerpt' => "Navigating {$topic} under the Ontario Residential Tenancies Act can feel daunting. Here is our expert breakdown of the rules, timelines, and rights.",
            'body' => <<<HTML
<h2>Executive Summary</h2>
<p>In Ontario's competitive rental market, understanding your rights and obligations under the <strong>Residential Tenancies Act (RTA)</strong> is critical for both landlords and tenants. This comprehensive guide outlines the key provisions, procedural requirements, and practical tips surrounding <strong>{$topic}</strong>.</p>

<h2>Legal Framework Under the Ontario RTA</h2>
<p>The Ontario Landlord and Tenant Board (LTB) resolves disputes and regulates standard operating practices. When dealing with tenancy matters:</p>
<ul>
    <li><strong>Standard Documentation:</strong> Always utilize the mandatory Ontario Standard Form of Lease.</li>
    <li><strong>Statutory Timelines:</strong> Formal notices must adhere strictly to LTB requirements and prescribed calendar days.</li>
    <li><strong>Record Keeping:</strong> Maintain dated written communication and inspection logs for all property events.</li>
</ul>

<h2>Actionable Best Practices for Landlords</h2>
<p>For property owners and rental operators, proactive compliance avoids costly hearing delays at the LTB. Conduct regular seasonal inspections, provide full 24-hour written notices before entering, and communicate transparently with residents.</p>

<h2>Key Protections for Tenants &amp; Newcomers</h2>
<p>Tenants, particularly newcomers and students arriving in Toronto, Ottawa, or the GTA, must recognize that standard deposits are restricted to first and last month's rent. Damage deposits, cleaning deposits, and unauthorized extra fees are prohibited under Section 134 of the RTA.</p>

<h2>Conclusion</h2>
<p>Whether you own an investment property or rent your home, knowing the law creates a smoother, stress-free tenancy experience. For professional leasing advisory and complete rental management, connect with the specialists at Housing365.</p>
HTML
            ,
            'tags' => ['Ontario RTA', 'Tenant Rights', 'Landlord Advice', 'Housing365 Guides'],
            'linkedin_caption' => <<<CAPTION
🏢 New on the Housing365 Rental Advisory: {$topic}

Understanding residential tenancy guidelines in Ontario is essential for landlords seeking compliant operations and tenants looking for peace of mind.

Key takeaways in this week's guide:
✅ Key statutory requirements under the Ontario RTA
✅ How to document notices properly to prevent LTB disputes
✅ Tenant rights on deposits and landlord maintenance obligations

Read the complete breakdown on our blog: https://housing365.ca/blog/{$uniqueSlug}

#Housing365 #OntarioRealEstate #TorontoRentals #PropertyManagement #CanadianLandlords
CAPTION
        ];
    }
}
