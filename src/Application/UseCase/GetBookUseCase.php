<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;

/**
 * Get Book Use Case
 */
class GetBookUseCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        LoggerInterface $logger
    ) {
        $this->bookRepository = $bookRepository;
        $this->logger = $logger;
    }

    /**
     * Execute the use case - Get book by ID
     */
    public function executeById(int $id): ?Book
    {
        $this->logger->debug("Retrieving book by ID", ['id' => $id]);

        $book = $this->bookRepository->findById($id);

        if ($book === null) {
            $this->logger->debug("Book not found", ['id' => $id]);
        }

        return $book;
    }

    /**
     * Execute the use case - Get book by ISBN
     */
    public function executeByIsbn(string $isbn): ?Book
    {
        $this->logger->debug("Retrieving book by ISBN", ['isbn' => $isbn]);

        $book = $this->bookRepository->findByIsbn($isbn);

        if ($book === null) {
            $this->logger->debug("Book not found", ['isbn' => $isbn]);
        }

        return $book;
    }
}
