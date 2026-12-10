<?php

namespace App\Exceptions;

use RuntimeException;

/** A rule of the pickup system was not met. Controllers turn it into a JSON error. */
class PickupException extends RuntimeException
{
    public function __construct(string $message, public string $errorCode = 'rejected', public int $status = 422, public array $extra = [])
    {
        parent::__construct($message);
    }
}
