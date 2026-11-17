<?php

namespace App\Services\Payment;

use App\Models\Reservation;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Charge a reservation using the gateway.
     *
     * @param Reservation $reservation
     * @param array $paymentData (card info, simulated outcomes, etc.)
     * @param string $idempotencyKey
     * @return PaymentResult
     */
    public function charge(Reservation $reservation, array $paymentData, string $idempotencyKey): PaymentResult;

    /**
     * Verify incoming webhook cryptographic signature.
     *
     * @param Request $request
     * @return bool
     */
    public function verifyWebhook(Request $request): bool;

    /**
     * Parse webhook payload to extract transaction and reservation reference.
     *
     * @param Request $request
     * @return array{reservation_reference: string, transaction_reference: string, status: string, amount: float}
     */
    public function parseWebhook(Request $request): array;
}
