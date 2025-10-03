<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;

/**
 * Search Books Use Case
 */
class SearchBooksUseCase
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
     * Execute the use case
     *
     * @return array
     */
    public function execute(string $query): array
    {
        $this->logger->info("Searching books", ['query' => $query]);

        if (empty(trim($query))) {
            return [];
        }

        $books = $this->bookRepository->search($query);

        $this->logger->info("Books found", [
            'query' => $query,
            'count' => count($books),
        ]);

        return $books;
    }
}
