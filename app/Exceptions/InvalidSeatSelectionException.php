<?php

namespace App\Exceptions;

use Exception;

class InvalidSeatSelectionException extends Exception
{
    public function __construct(string $message = "La sélection de sièges est invalide.", int $code = 422)
    {
        parent::__construct($message, $code);
    }
}
