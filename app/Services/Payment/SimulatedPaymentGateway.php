<?php

namespace App\Services\Payment;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    /**
     * Process simulated payment transaction.
     */
    public function charge(Reservation $reservation, array $paymentData, string $idempotencyKey): PaymentResult
    {
        $simulationAction = $paymentData['simulation_action'] ?? 'success';
        $cardNumber = preg_replace('/\s+/', '', (string) ($paymentData['card_number'] ?? ''));

        // Check for simulated failure scenarios
        if ($simulationAction === 'fail' || str_ends_with($cardNumber, '0000') || str_contains(strtolower($cardNumber), 'fail')) {
            return PaymentResult::failure(
                'Paiement refusé : Provision insuffisante ou carte non autorisée (Code: 51).',
                'tx_fail_' . Str::random(16),
                [
                    'gateway' => 'simulation',
                    'action' => 'fail',
                    'idempotency_key' => $idempotencyKey,
                    'amount' => $reservation->total_amount,
                    'timestamp' => now()->toIso8601String(),
                ]
            );
        }

        // Default successful transaction
        $transactionReference = 'tx_sim_' . strtoupper(Str::random(18));

        return PaymentResult::success(
            $transactionReference,
            [
                'gateway' => 'simulation',
                'action' => 'success',
                'idempotency_key' => $idempotencyKey,
                'amount' => $reservation->total_amount,
                'card_brand' => 'Visa',
                'last4' => substr($cardNumber, -4) ?: '4242',
                'timestamp' => now()->toIso8601String(),
            ]
        );
    }

    /**
     * Verify cryptographic signature for webhook payload.
     */
    public function verifyWebhook(Request $request): bool
    {
        $signature = $request->header('X-EventFlow-Signature') ?? $request->header('X-Webhook-Signature');

        if (!$signature) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $request->getContent(), config('app.key'));

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Parse webhook payload.
     */
    public function parseWebhook(Request $request): array
    {
        $data = $request->json()->all();

        return [
            'reservation_reference' => (string) ($data['reservation_reference'] ?? ''),
            'transaction_reference' => (string) ($data['transaction_reference'] ?? ('tx_wh_' . Str::random(16))),
            'status' => (string) ($data['status'] ?? 'completed'),
            'amount' => (float) ($data['amount'] ?? 0.0),
        ];
    }
}
