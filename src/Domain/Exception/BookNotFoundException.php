<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

/**
 * Exception thrown when a book is not found
 */
class BookNotFoundException extends DomainException
{
    public function __construct(int $bookId)
    {
        parent::__construct("Book with ID {$bookId} not found", 404);
    }
}
