<?php

namespace App\Core\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GeminiClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function textModel(): string
    {
        return (string) (config('services.gemini.text_model') ?: 'gemini-4-hydrogen');
    }

    public function imageModel(): string
    {
        return (string) (config('services.gemini.image_model') ?: 'gemini-nano-banana-3');
    }

    /**
     * Call the Google Gemini Interactions API (/v1/interactions or /v1beta/interactions).
     *
     * @param  array<string, mixed>  $payload
     * @return array{interaction_id: ?string, status: ?string, output_text: string, output_images: list<array{data: string, mime_type: string}>, raw: array<string, mixed>}
     */
    public function createInteraction(array $payload, ?string $apiVersion = null, ?int $timeout = null): array
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured. Please add GEMINI_API_KEY to your .env file.');
        }

        $version = $apiVersion ?: (string) (config('services.gemini.api_version') ?: 'v1beta');
        $baseUrl = rtrim((string) (config('services.gemini.base_url') ?: 'https://generativelanguage.googleapis.com'), '/');
        $endpoint = "{$baseUrl}/{$version}/interactions";
        $effectiveTimeout = $timeout ?? (int) (config('services.gemini.timeout') ?: 120);

        $response = Http::timeout($effectiveTimeout)
            ->retry(2, 500, throw: false)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->post($endpoint, $payload);

        if (! $response->successful()) {
            $errorMsg = $response->json('error.message')
                ?? $response->json('message')
                ?? Str::limit($response->body(), 300);
            throw new RuntimeException("Gemini Interactions API error ({$response->status()}): {$errorMsg}");
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            throw new RuntimeException('Gemini Interactions API returned an invalid JSON payload.');
        }

        $status = $raw['status'] ?? null;
        if ($status === 'failed') {
            $err = is_array($raw['error'] ?? null)
                ? ($raw['error']['message'] ?? json_encode($raw['error']))
                : (string) ($raw['error'] ?? 'Unknown failure');
            throw new RuntimeException("Gemini interaction failed: {$err}");
        }

        return [
            'interaction_id' => $raw['id'] ?? null,
            'status' => $status,
            'output_text' => $this->extractOutputText($raw),
            'output_images' => $this->extractOutputImages($raw),
            'raw' => $raw,
        ];
    }

    /**
     * Generate plain text via the Interactions API.
     */
    public function generateText(
        string|array $input,
        ?string $systemInstruction = null,
        ?string $model = null,
        ?string $previousInteractionId = null,
        array $generationConfig = [],
        bool $store = true,
    ): array {
        $payload = [
            'model' => $model ?: $this->textModel(),
            'input' => $input,
            'store' => $store,
        ];

        if (filled($systemInstruction)) {
            $payload['system_instruction'] = $systemInstruction;
        }
        if (filled($previousInteractionId)) {
            $payload['previous_interaction_id'] = $previousInteractionId;
        }
        if (! empty($generationConfig)) {
            $payload['generation_config'] = $generationConfig;
        }

        $result = $this->createInteraction($payload, 'v1');

        return [
            'text' => $result['output_text'],
            'interaction_id' => $result['interaction_id'],
            'raw' => $result['raw'],
        ];
    }

    /**
     * Generate guaranteed JSON matching a JSON Schema via response_format.
     *
     * @param  array<string, mixed>  $schema
     * @return array{data: array<string, mixed>, interaction_id: ?string, raw_text: string}
     */
    public function generateStructuredJson(
        string|array $input,
        array $schema,
        ?string $systemInstruction = null,
        ?string $model = null,
        ?string $previousInteractionId = null,
        array $generationConfig = [],
        bool $store = true,
    ): array {
        $payload = [
            'model' => $model ?: $this->textModel(),
            'input' => $input,
            'store' => $store,
            'response_format' => [
                'type' => 'text',
                'mime_type' => 'application/json',
                'schema' => $schema,
            ],
        ];

        if (filled($systemInstruction)) {
            $payload['system_instruction'] = $systemInstruction;
        }
        if (filled($previousInteractionId)) {
            $payload['previous_interaction_id'] = $previousInteractionId;
        }
        if (! empty($generationConfig)) {
            $payload['generation_config'] = $generationConfig;
        }

        $result = $this->createInteraction($payload, 'v1');
        $decoded = $this->decodeJsonText($result['output_text']);

        return [
            'data' => $decoded,
            'interaction_id' => $result['interaction_id'],
            'raw_text' => $result['output_text'],
        ];
    }

    /**
     * Generate an image via Nano Banana 3 (v1beta/interactions).
     * Omits max_output_tokens per Gemini API guidelines and uses extended timeout.
     *
     * @return array{bytes: string, mime_type: string, caption: string, interaction_id: ?string}
     */
    public function generateImage(
        string|array $input,
        string $aspectRatio = '16:9',
        string $imageSize = '2K',
        string $mimeType = 'image/jpeg',
        string $thinkingLevel = 'medium',
        ?string $model = null,
        ?string $previousInteractionId = null,
    ): array {
        $effectiveModel = $model ?: $this->imageModel();
        $allowedThinking = in_array($thinkingLevel, ['minimal', 'medium', 'high'], true) ? $thinkingLevel : 'medium';

        $payload = [
            'model' => $effectiveModel,
            'input' => $input,
            'response_modalities' => ['text', 'image'],
            'generation_config' => [
                'thinking_level' => $allowedThinking,
            ],
            'response_format' => [
                'type' => 'image',
                'mime_type' => $mimeType,
                'aspect_ratio' => $aspectRatio,
                'image_size' => $imageSize,
            ],
        ];

        if (filled($previousInteractionId)) {
            $payload['previous_interaction_id'] = $previousInteractionId;
        }

        $imageTimeout = max(300, (int) (config('services.gemini.image_timeout') ?: 300));
        $result = $this->createInteraction($payload, 'v1beta', $imageTimeout);

        $firstImage = $result['output_images'][0] ?? null;
        if (! $firstImage || empty($firstImage['data'])) {
            throw new RuntimeException('Gemini image model returned no image content.');
        }

        $decodedBytes = base64_decode((string) $firstImage['data'], true);
        if ($decodedBytes === false || $decodedBytes === '') {
            throw new RuntimeException('Gemini returned invalid base64 image payload.');
        }

        return [
            'bytes' => $decodedBytes,
            'mime_type' => (string) ($firstImage['mime_type'] ?? $mimeType),
            'caption' => trim($result['output_text']),
            'interaction_id' => $result['interaction_id'],
        ];
    }

    /**
     * Extract trailing model_output text blocks from an Interaction response.
     *
     * @param  array<string, mixed>  $raw
     */
    protected function extractOutputText(array $raw): string
    {
        if (! empty($raw['output_text']) && is_string($raw['output_text'])) {
            return trim($raw['output_text']);
        }

        $steps = (array) ($raw['steps'] ?? []);
        $chunks = [];

        // Read trailing consecutive model_output steps (mirrors SDK output_text semantics)
        for ($i = count($steps) - 1; $i >= 0; $i--) {
            $step = $steps[$i] ?? [];
            if (! is_array($step)) {
                continue;
            }
            $type = $step['type'] ?? '';
            if ($type !== 'model_output') {
                if (! empty($chunks)) {
                    break;
                }
                continue;
            }

            $stepText = [];
            foreach ((array) ($step['content'] ?? []) as $item) {
                if (is_array($item) && ($item['type'] ?? '') === 'text' && isset($item['text'])) {
                    $stepText[] = (string) $item['text'];
                }
            }

            if (! empty($stepText)) {
                array_unshift($chunks, implode("\n", $stepText));
            }
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * Extract generated image blocks from model_output steps.
     *
     * @param  array<string, mixed>  $raw
     * @return list<array{data: string, mime_type: string}>
     */
    protected function extractOutputImages(array $raw): array
    {
        $images = [];

        if (! empty($raw['output_image']['data'])) {
            $images[] = [
                'data' => (string) $raw['output_image']['data'],
                'mime_type' => (string) ($raw['output_image']['mime_type'] ?? 'image/png'),
            ];

            return $images;
        }

        foreach ((array) ($raw['steps'] ?? []) as $step) {
            if (! is_array($step) || ($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ((array) ($step['content'] ?? []) as $item) {
                if (is_array($item) && ($item['type'] ?? '') === 'image' && ! empty($item['data'])) {
                    $images[] = [
                        'data' => (string) $item['data'],
                        'mime_type' => (string) ($item['mime_type'] ?? 'image/png'),
                    ];
                }
            }
        }

        return $images;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJsonText(string $rawText): array
    {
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
        if (! is_array($decoded) && preg_match('/\{[\s\S]*\}/', $cleaned, $matches)) {
            $decoded = json_decode($matches[0], true);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('Failed to decode structured JSON from Gemini response: ' . Str::limit($rawText, 240));
        }

        return $decoded;
    }
}
