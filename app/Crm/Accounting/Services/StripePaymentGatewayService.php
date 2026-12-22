<?php

namespace App\Crm\Accounting\Services;

use App\Core\Audit\CrmAuditService;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmPayment;
use App\Core\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class StripePaymentGatewayService
{
    public const SIGNATURE_TOLERANCE_SECONDS = 300;

    public function __construct(
        protected AccountingService $accounting,
        protected CrmAuditService $audit,
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * @return array{mode: string, url: string, session_id: string}
     */
    public function createCheckoutSession(
        CrmInvoice $invoice,
        string $successUrl,
        string $cancelUrl
    ): array {
        $amountCents = (int) round($invoice->balance_due * 100);
        if ($amountCents <= 0) {
            throw new RuntimeException('Invoice has no remaining balance due.');
        }

        if (! $this->isConfigured()) {
            return [
                'mode' => 'sandbox',
                'session_id' => 'cs_sandbox_' . Str::random(16),
                'url' => route('portal.invoices.sandbox-checkout', $invoice),
            ];
        }

        $response = Http::withToken(config('services.stripe.secret'))
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'payment_method_types[0]' => 'card',
                'payment_method_types[1]' => 'us_bank_account',
                'line_items[0][price_data][currency]' => config('services.stripe.currency', 'usd'),
                'line_items[0][price_data][product_data][name]' => "{$invoice->invoice_number}: {$invoice->description}",
                'line_items[0][price_data][unit_amount]' => $amountCents,
                'line_items[0][quantity]' => 1,
                'metadata[invoice_id]' => $invoice->id,
                'metadata[invoice_number]' => $invoice->invoice_number,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Stripe Checkout creation failed: ' . $response->body());
        }

        $json = $response->json();

        return [
            'mode' => 'stripe',
            'session_id' => $json['id'] ?? '',
            'url' => $json['url'] ?? $cancelUrl,
        ];
    }

    public function reconcilePaidInvoice(
        CrmInvoice $invoice,
        float $amount,
        string $provider,
        string $externalPaymentId,
        ?User $actor = null
    ): CrmPayment {
        return Cache::lock("crm:stripe-pay:{$externalPaymentId}", 15)->block(10, function () use ($invoice, $amount, $provider, $externalPaymentId, $actor): CrmPayment {
            $existing = CrmPayment::where('external_payment_id', $externalPaymentId)->first();
            if ($existing) {
                return $existing;
            }

            return $this->accounting->recordPayment($invoice, [
                'amount' => $amount,
                'payment_method' => $provider === 'stripe' ? 'ach' : 'card_manual',
                'payment_provider' => $provider,
                'external_payment_id' => $externalPaymentId,
                'reference_number' => $externalPaymentId,
                'paid_at' => now(),
                'notes' => "Online payment settled via {$provider}",
            ], $actor);
        });
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = config('services.stripe.webhook_secret');
        if (blank($secret)) {
            return app()->environment(['local', 'testing']);
        }

        if (blank($signatureHeader)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            [$k, $v] = array_pad(explode('=', trim($segment), 2), 2, null);
            if ($k && $v) {
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1']) || ! ctype_digit((string) $parts['t'])) {
            return false;
        }

        // Enforce 5-minute replay tolerance on webhook timestamps
        if (abs(time() - (int) $parts['t']) > self::SIGNATURE_TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$parts['t']}.{$payload}", (string) $secret);

        return hash_equals($expected, (string) $parts['v1']);
    }
}
