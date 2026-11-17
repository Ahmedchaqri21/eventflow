<?php

namespace App\Exceptions;

use Exception;

class SeatsUnavailableException extends Exception
{
    protected array $unavailableSeatIds;

    public function __construct(string $message = "Un ou plusieurs sièges sélectionnés ne sont plus disponibles.", array $unavailableSeatIds = [], int $code = 409)
    {
        parent::__construct($message, $code);
        $this->unavailableSeatIds = $unavailableSeatIds;
    }

    public function getUnavailableSeatIds(): array
    {
        return $this->unavailableSeatIds;
    }
}
