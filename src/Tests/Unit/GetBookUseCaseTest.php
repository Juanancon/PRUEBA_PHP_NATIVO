<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\GetBookUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class GetBookUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;
    private GetBookUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->useCase = new GetBookUseCase(
            $this->bookRepository,
            $this->logger
        );
    }

    public function testExecuteByIdReturnsBookWhenFound(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author',
            '9780451524935',
            2023,
            'Test description'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn($book);

        $result = $this->useCase->executeById($bookId);

        $this->assertInstanceOf(Book::class, $result);
        $this->assertEquals($bookId, $result->getId());
        $this->assertEquals('Test Book', $result->getTitle());
    }

    public function testExecuteByIdReturnsNullWhenNotFound(): void
    {
        $bookId = 999;

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn(null);

        $result = $this->useCase->executeById($bookId);

        $this->assertNull($result);
    }

    public function testExecuteByIsbnReturnsBookWhenFound(): void
    {
        $isbn = '9780451524935';
        $book = new Book(
            'Test Book',
            'Test Author',
            $isbn,
            2023,
            'Test description'
        );
        $book->setId(1);

        $this->bookRepository
            ->expects($this->once())
            ->method('findByIsbn')
            ->with($isbn)
            ->willReturn($book);

        $result = $this->useCase->executeByIsbn($isbn);

        $this->assertInstanceOf(Book::class, $result);
        $this->assertEquals($isbn, $result->getIsbn());
        $this->assertEquals('Test Book', $result->getTitle());
    }

    public function testExecuteByIsbnReturnsNullWhenNotFound(): void
    {
        $isbn = '9999999999999';

        $this->bookRepository
            ->expects($this->once())
            ->method('findByIsbn')
            ->with($isbn)
            ->willReturn(null);

        $result = $this->useCase->executeByIsbn($isbn);

        $this->assertNull($result);
    }

    public function testExecuteByIdLogsDebugInformation(): void
    {
        $bookId = 1;
        $book = new Book('Test Book', 'Test Author');
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($book);

        $this->logger
            ->expects($this->once())
            ->method('debug')
            ->with('Retrieving book by ID', ['id' => $bookId]);

        $this->useCase->executeById($bookId);
    }

    public function testExecuteByIsbnLogsDebugInformation(): void
    {
        $isbn = '9780451524935';
        $book = new Book('Test Book', 'Test Author', $isbn);

        $this->bookRepository
            ->expects($this->once())
            ->method('findByIsbn')
            ->willReturn($book);

        $this->logger
            ->expects($this->once())
            ->method('debug')
            ->with('Retrieving book by ISBN', ['isbn' => $isbn]);

        $this->useCase->executeByIsbn($isbn);
    }
}
