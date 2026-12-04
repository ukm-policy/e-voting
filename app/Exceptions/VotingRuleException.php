<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class VotingRuleException extends RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly int $statusCode = 422,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}

