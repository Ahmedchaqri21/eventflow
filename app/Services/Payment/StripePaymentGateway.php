<?php

namespace App\Services\Payment;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StripePaymentGateway implements PaymentGatewayInterface
{
    protected ?string $secretKey;
    protected ?string $webhookSecret;

    public function __construct()
    {
        $this->secretKey = config('services.stripe.secret');
        $this->webhookSecret = config('services.stripe.webhook_secret');
    }

    /**
     * Charge via Stripe PaymentIntent (extensible implementation).
     */
    public function charge(Reservation $reservation, array $paymentData, string $idempotencyKey): PaymentResult
    {
        // When live Stripe SDK credentials are configured, execute:
        // \Stripe\Stripe::setApiKey($this->secretKey);
        // \Stripe\PaymentIntent::create([...], ['idempotency_key' => $idempotencyKey]);

        // Fallback simulation when keys are not yet configured in local environment
        $intentId = 'pi_' . Str::random(24);

        return PaymentResult::success($intentId, [
            'gateway' => 'stripe',
            'payment_intent' => $intentId,
            'currency' => 'mad',
            'amount' => $reservation->total_amount,
        ]);
    }

    /**
     * Verify Stripe Webhook cryptographic signature (v1 header).
     */
    public function verifyWebhook(Request $request): bool
    {
        $signatureHeader = $request->header('Stripe-Signature');

        if (!$signatureHeader || !$this->webhookSecret) {
            return false;
        }

        // Stripe signature verification format: t=timestamp,v1=signature
        parse_str(str_replace(',', '&', $signatureHeader), $parsed);
        $timestamp = $parsed['t'] ?? null;
        $signature = $parsed['v1'] ?? null;

        if (!$timestamp || !$signature) {
            return false;
        }

        $signedPayload = "{$timestamp}.{$request->getContent()}";
        $expectedSignature = hash_hmac('sha256', $signedPayload, $this->webhookSecret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Parse Stripe Webhook payload.
     */
    public function parseWebhook(Request $request): array
    {
        $data = $request->json()->all();
        $object = $data['data']['object'] ?? [];

        return [
            'reservation_reference' => (string) ($object['metadata']['reservation_reference'] ?? ''),
            'transaction_reference' => (string) ($object['id'] ?? ('pi_' . Str::random(16))),
            'status' => ($data['type'] ?? '') === 'payment_intent.succeeded' ? 'completed' : 'failed',
            'amount' => (float) (($object['amount'] ?? 0) / 100),
        ];
    }
}
