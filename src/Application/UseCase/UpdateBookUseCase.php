<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\ExternalBookServiceInterface;
use App\Domain\Service\LoggerInterface;
use App\Domain\Service\CacheInterface;
use App\Application\Factory\BookFactory;

/**
 * Update Book Use Case
 */
class UpdateBookUseCase
{
    private BookRepositoryInterface $bookRepository;
    private ExternalBookServiceInterface $externalBookService;
    private LoggerInterface $logger;
    private CacheInterface $cache;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        ExternalBookServiceInterface $externalBookService,
        LoggerInterface $logger,
        CacheInterface $cache
    ) {
        $this->bookRepository = $bookRepository;
        $this->externalBookService = $externalBookService;
        $this->logger = $logger;
        $this->cache = $cache;
    }

    /**
     * Execute the use case
     *
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function execute(int $id, array $data): Book
    {
        $this->logger->info("Updating book", ['id' => $id]);

        // Find existing book
        $book = $this->bookRepository->findById($id);

        if ($book === null) {
            $this->logger->warning("Book not found", ['id' => $id]);
            throw new \RuntimeException("Book with ID {$id} not found");
        }

        // Update fields
        if (isset($data['title'])) {
            $book->setTitle($data['title']);
        }

        if (isset($data['author'])) {
            $book->setAuthor($data['author']);
        }

        if (isset($data['isbn'])) {
            $newIsbn = $data['isbn'];

            // Check if ISBN is changing and if new ISBN already exists (skip check for empty ISBN)
            if ($newIsbn !== '' && $newIsbn !== $book->getIsbn() && $this->bookRepository->existsByIsbn($newIsbn)) {
                throw new \RuntimeException("Book with ISBN {$newIsbn} already exists");
            }

            $book->setIsbn($newIsbn);
        }

        if (isset($data['publication_year'])) {
            $book->setPublicationYear((int)$data['publication_year']);
        }

        if (isset($data['description'])) {
            $book->setDescription($data['description']);
        }

        if (isset($data['cover_url'])) {
            $book->setCoverUrl($data['cover_url']);
        }

        $updated = $this->bookRepository->update($book);

        if (!$updated) {
            $this->logger->error("Failed to update book", ['id' => $id]);
            throw new \RuntimeException("Failed to update book");
        }

        if ($book->getIsbn()) {
            $this->cache->delete('book_isbn_' . $book->getIsbn());
        }

        $this->logger->info("Book updated successfully", ['id' => $id]);

        return $book;
    }
}
