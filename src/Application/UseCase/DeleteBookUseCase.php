<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use App\Domain\Service\CacheInterface;

/**
 * Delete Book Use Case
 */
class DeleteBookUseCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;
    private CacheInterface $cache;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        LoggerInterface $logger,
        CacheInterface $cache
    ) {
        $this->bookRepository = $bookRepository;
        $this->logger = $logger;
        $this->cache = $cache;
    }

    /**
     * Execute the use case
     *
     * @throws \RuntimeException
     */
    public function execute(int $id): bool
    {
        $this->logger->info("Deleting book", ['id' => $id]);

        $book = $this->bookRepository->findById($id);

        if ($book === null) {
            $this->logger->warning("Book not found", ['id' => $id]);
            throw new \RuntimeException("Book with ID {$id} not found");
        }

        $isbn = $book->getIsbn();

        $deleted = $this->bookRepository->delete($id);

        if (!$deleted) {
            $this->logger->error("Failed to delete book", ['id' => $id]);
            throw new \RuntimeException("Failed to delete book");
        }

        if ($isbn) {
            $this->cache->delete('book_isbn_' . $isbn);
        }

        $this->logger->info("Book deleted successfully", ['id' => $id]);

        return true;
    }
}
