<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\DeleteBookUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use App\Domain\Service\CacheInterface;
use PHPUnit\Framework\TestCase;

class DeleteBookUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;
    private CacheInterface $cache;
    private DeleteBookUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->cache = $this->createMock(CacheInterface::class);

        $this->useCase = new DeleteBookUseCase(
            $this->bookRepository,
            $this->logger,
            $this->cache
        );
    }

    public function testExecuteDeletesBookSuccessfully(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author',
            '9780451524935'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn($book);

        $this->bookRepository
            ->expects($this->once())
            ->method('delete')
            ->with($bookId)
            ->willReturn(true);

        $this->cache
            ->expects($this->once())
            ->method('delete')
            ->with('book_isbn_9780451524935');

        $result = $this->useCase->execute($bookId);

        $this->assertTrue($result);
    }

    public function testExecuteThrowsExceptionWhenBookNotFound(): void
    {
        $bookId = 999;

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn(null);

        $this->bookRepository
            ->expects($this->never())
            ->method('delete');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Book with ID 999 not found');

        $this->useCase->execute($bookId);
    }

    public function testExecuteThrowsExceptionWhenDeleteFails(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author',
            '9780451524935'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn($book);

        $this->bookRepository
            ->expects($this->once())
            ->method('delete')
            ->with($bookId)
            ->willReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete book');

        $this->useCase->execute($bookId);
    }

    public function testExecuteInvalidatesCacheWhenIsbnExists(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author',
            '9780451524935'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($book);

        $this->bookRepository
            ->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $this->cache
            ->expects($this->once())
            ->method('delete')
            ->with('book_isbn_9780451524935');

        $this->useCase->execute($bookId);
    }

    public function testExecuteDoesNotInvalidateCacheWhenNoIsbn(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($book);

        $this->bookRepository
            ->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $this->cache
            ->expects($this->never())
            ->method('delete');

        $this->useCase->execute($bookId);
    }

    public function testExecuteLogsSuccessfulDeletion(): void
    {
        $bookId = 1;
        $book = new Book(
            'Test Book',
            'Test Author',
            '9780451524935'
        );
        $book->setId($bookId);

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($book);

        $this->bookRepository
            ->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $this->logger
            ->expects($this->exactly(2))
            ->method('info');

        $this->useCase->execute($bookId);
    }
}
