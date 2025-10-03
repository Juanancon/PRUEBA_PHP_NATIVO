<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\ExternalBookServiceInterface;
use App\Domain\Service\LoggerInterface;
use App\Application\Factory\BookFactory;

/**
 * Create Book Use Case
 */
class CreateBookUseCase
{
    private BookRepositoryInterface $bookRepository;
    private ExternalBookServiceInterface $externalBookService;
    private LoggerInterface $logger;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        ExternalBookServiceInterface $externalBookService,
        LoggerInterface $logger
    ) {
        $this->bookRepository = $bookRepository;
        $this->externalBookService = $externalBookService;
        $this->logger = $logger;
    }

    /**
     * Execute the use case
     *
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function execute(array $data): Book
    {
        $this->logger->info("Creating new book", ['isbn' => $data['isbn'] ?? 'N/A']);

        // Check if book already exists (skip check for empty ISBN)
        if (isset($data['isbn']) && $data['isbn'] !== '' && $this->bookRepository->existsByIsbn($data['isbn'])) {
            $this->logger->warning("Book already exists", ['isbn' => $data['isbn']]);
            throw new \RuntimeException("Book with ISBN {$data['isbn']} already exists");
        }

        // Create book entity from request data
        $book = BookFactory::createFromRequest($data);

        // Save to database (no auto-enrichment from Open Library in manual creation)
        $savedBook = $this->bookRepository->save($book);

        $this->logger->info("Book created successfully", [
            'id' => $savedBook->getId(),
            'isbn' => $savedBook->getIsbn(),
        ]);

        return $savedBook;
    }
}
