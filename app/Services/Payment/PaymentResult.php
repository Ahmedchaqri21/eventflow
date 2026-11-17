<?php

namespace App\Services\Payment;

class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $transactionReference,
        public readonly ?string $errorMessage = null,
        public readonly array $rawResponse = []
    ) {}

    public static function success(string $transactionReference, array $rawResponse = []): self
    {
        return new self(
            success: true,
            transactionReference: $transactionReference,
            errorMessage: null,
            rawResponse: $rawResponse
        );
    }

    public static function failure(string $errorMessage, ?string $transactionReference = null, array $rawResponse = []): self
    {
        return new self(
            success: false,
            transactionReference: $transactionReference ?? ('failed_' . bin2hex(random_bytes(8))),
            errorMessage: $errorMessage,
            rawResponse: $rawResponse
        );
    }
}
