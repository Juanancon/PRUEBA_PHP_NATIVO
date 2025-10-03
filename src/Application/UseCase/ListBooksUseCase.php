<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;

/**
 * List Books Use Case
 */
class ListBooksUseCase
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
     * @return array Returns ['books' => Book[], 'total' => int]
     */
    public function execute(int $limit = 100, int $offset = 0, string $sortBy = 'created_at', string $sortOrder = 'DESC'): array
    {
        $this->logger->debug("Listing books", [
            'limit' => $limit,
            'offset' => $offset,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
        ]);

        $books = $this->bookRepository->findAll($limit, $offset, $sortBy, $sortOrder);
        $total = $this->bookRepository->count();

        return [
            'books' => $books,
            'total' => $total,
        ];
    }
}
