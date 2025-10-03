<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * Exception thrown when authentication fails
 */
class UnauthorizedException extends DomainException
{
    public function __construct(string $message = 'Unauthorized')
    {
        parent::__construct($message, 401);
    }
}
