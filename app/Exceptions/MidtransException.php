<?php

namespace App\Exceptions;

use RuntimeException;

class MidtransException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'MIDTRANS_ERROR',
        public readonly int $httpStatus = 422
    ) {
        parent::__construct($message);
    }
}
