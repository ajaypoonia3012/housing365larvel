<?php

namespace App\Crm\Accounting\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Accounting\Models\CrmStripeWebhookEvent;
use App\Crm\Accounting\Services\AccountingService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Esign\Services\ESignatureService;
use App\Crm\Accounting\Services\StripePaymentGatewayService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CrmWebhookController extends Controller
{
    public function stripe(
        Request $request,
        StripePaymentGatewayService $gateway,
        AccountingService $accounting,
        CrmAuditService $audit
    ): JsonResponse {
        $rawBody = $request->getContent();
        if (! $gateway->verifyWebhookSignature($rawBody, $request->header('Stripe-Signature'))) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $payload = $request->json()->all();
        $eventType = (string) ($payload['type'] ?? 'unknown');
        $eventId = trim((string) ($payload['id'] ?? ''));
        if ($eventId === '') {
            $eventId = 'evt_hash_' . hash('sha256', $rawBody);
        }

        return Cache::lock("crm:stripe-evt:{$eventId}", 20)->block(10, function () use ($eventId, $eventType, $rawBody, $payload, $gateway, $accounting, $audit): JsonResponse {
            try {
                $eventRecord = CrmStripeWebhookEvent::create([
                    'event_id' => $eventId,
                    'event_type' => $eventType,
                    'status' => 'processing',
                    'payload_hash' => hash('sha256', $rawBody),
                ]);
            } catch (UniqueConstraintViolationException) {
                return response()->json(['received' => true, 'duplicate' => true]);
            }

            try {
                $obj = $payload['data']['object'] ?? [];

                if ($eventType === 'checkout.session.completed') {
                    $invoiceId = $obj['metadata']['invoice_id'] ?? null;
                    $amountTotal = isset($obj['amount_total']) ? ((float) $obj['amount_total'] / 100.0) : null;
                    $externalId = (string) ($obj['payment_intent'] ?? $obj['id'] ?? '');

                    if ($invoiceId && $externalId !== '') {
                        $invoice = CrmInvoice::find($invoiceId);
                        if ($invoice) {
                            $gateway->reconcilePaidInvoice(
                                $invoice,
                                $amountTotal ?? $invoice->balance_due,
                                'stripe',
                                $externalId
                            );
                        }
                    }
                } elseif ($eventType === 'charge.refunded') {
                    $paymentIntentId = (string) ($obj['payment_intent'] ?? '');
                    $refundedDollars = isset($obj['amount_refunded']) ? ((float) $obj['amount_refunded'] / 100.0) : null;
                    $payment = $paymentIntentId !== '' ? CrmPayment::where('external_payment_id', $paymentIntentId)->first() : null;

                    if ($payment) {
                        $delta = $refundedDollars !== null
                            ? max(0.0, round($refundedDollars - (float) $payment->refunded_amount, 2))
                            : null;
                        if ($delta === null || $delta > 0) {
                            $accounting->reversePayment($payment, 'refund', $delta, (string) ($obj['id'] ?? $eventId));
                        }
                    }
                } elseif ($eventType === 'charge.dispute.created') {
                    $paymentIntentId = (string) ($obj['payment_intent'] ?? '');
                    $disputeAmount = isset($obj['amount']) ? ((float) $obj['amount'] / 100.0) : null;
                    $payment = $paymentIntentId !== '' ? CrmPayment::where('external_payment_id', $paymentIntentId)->first() : null;

                    if ($payment) {
                        $accounting->reversePayment($payment, 'dispute', $disputeAmount, (string) ($obj['id'] ?? $eventId));
                    }
                } elseif ($eventType === 'payment_intent.payment_failed') {
                    $invoiceId = $obj['metadata']['invoice_id'] ?? null;
                    $invoice = $invoiceId ? CrmInvoice::find($invoiceId) : null;
                    $reason = $obj['last_payment_error']['message'] ?? 'Payment attempt failed';
                    $audit->log(null, $invoice, 'stripe_payment_failed', [], [
                        'event_id' => $eventId,
                        'payment_intent' => $obj['id'] ?? null,
                        'reason' => $reason,
                    ]);
                }

                $eventRecord->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);

                return response()->json(['received' => true]);
            } catch (\Throwable $e) {
                $eventRecord->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
                throw $e;
            }
        });
    }

    public function esign(Request $request, ESignatureService $service): JsonResponse
    {
        $secret = config('services.esign.webhook_secret');
        if (blank($secret) && ! app()->environment(['local', 'testing'])) {
            return response()->json(['error' => 'Webhook secret not configured'], 403);
        }
        if (filled($secret) && ! hash_equals((string) $secret, (string) $request->header('X-CRM-Webhook-Secret'))) {
            return response()->json(['error' => 'Invalid webhook secret'], 403);
        }

        $externalId = $request->input('external_envelope_id');
        $envelopeNumber = $request->input('envelope_number');
        $status = $request->input('status', 'completed');

        $envelope = CrmEsignEnvelope::when($externalId, fn ($q) => $q->where('external_envelope_id', $externalId))
            ->when(! $externalId && $envelopeNumber, fn ($q) => $q->where('envelope_number', $envelopeNumber))
            ->first();

        if (! $envelope) {
            return response()->json(['error' => 'Envelope not found'], 404);
        }

        if ($status === 'completed' && $envelope->status !== CrmEsignEnvelope::STATUS_COMPLETED) {
            $service->completeEnvelope(
                $envelope,
                $request->input('signature_text', $envelope->recipient_name),
                $request->ip()
            );
        }

        return response()->json(['received' => true, 'envelope' => $envelope->envelope_number]);
    }
}
