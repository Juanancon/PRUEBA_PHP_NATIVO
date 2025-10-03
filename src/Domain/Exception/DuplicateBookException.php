<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * Exception thrown when attempting to create a duplicate book
 */
class DuplicateBookException extends DomainException
{
    public function __construct(string $isbn)
    {
        parent::__construct("Book with ISBN {$isbn} already exists", 409);
    }
}
