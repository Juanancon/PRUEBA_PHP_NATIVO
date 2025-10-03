<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\UpdateBookUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\ExternalBookServiceInterface;
use App\Domain\Service\LoggerInterface;
use App\Domain\Service\CacheInterface;
use PHPUnit\Framework\TestCase;

class UpdateBookUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private ExternalBookServiceInterface $externalService;
    private LoggerInterface $logger;
    private CacheInterface $cache;
    private UpdateBookUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->externalService = $this->createMock(ExternalBookServiceInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->cache = $this->createMock(CacheInterface::class);

        $this->useCase = new UpdateBookUseCase(
            $this->bookRepository,
            $this->externalService,
            $this->logger,
            $this->cache
        );
    }

    public function testExecuteUpdatesBookSuccessfully(): void
    {
        $bookId = 1;
        $existingBook = new Book(
            'Old Title',
            'Old Author',
            '9780451524935',
            2020,
            'Old description'
        );
        $existingBook->setId($bookId);

        $updateData = [
            'title' => 'Updated Title',
            'author' => 'Updated Author',
            'description' => 'Updated description',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn($existingBook);

        $this->bookRepository
            ->expects($this->once())
            ->method('update')
            ->willReturn(true);

        $this->cache
            ->expects($this->once())
            ->method('delete')
            ->with('book_isbn_9780451524935');

        $result = $this->useCase->execute($bookId, $updateData);

        $this->assertInstanceOf(Book::class, $result);
        $this->assertEquals('Updated Title', $result->getTitle());
        $this->assertEquals('Updated Author', $result->getAuthor());
        $this->assertEquals('Updated description', $result->getDescription());
        $this->assertEquals('9780451524935', $result->getIsbn());
    }

    public function testExecuteThrowsExceptionWhenBookNotFound(): void
    {
        $bookId = 999;
        $updateData = ['title' => 'New Title'];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn(null);

        $this->bookRepository
            ->expects($this->never())
            ->method('update');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Book with ID 999 not found');

        $this->useCase->execute($bookId, $updateData);
    }

    public function testExecuteThrowsExceptionWhenIsbnAlreadyExists(): void
    {
        $bookId = 1;
        $existingBook = new Book(
            'Original Title',
            'Original Author',
            '9780451524935'
        );
        $existingBook->setId($bookId);

        $updateData = [
            'isbn' => '9781234567890',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->with($bookId)
            ->willReturn($existingBook);

        $this->bookRepository
            ->expects($this->once())
            ->method('existsByIsbn')
            ->with('9781234567890')
            ->willReturn(true);

        $this->bookRepository
            ->expects($this->never())
            ->method('update');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Book with ISBN 9781234567890 already exists');

        $this->useCase->execute($bookId, $updateData);
    }

    public function testExecuteUpdatesOnlyProvidedFields(): void
    {
        $bookId = 1;
        $existingBook = new Book(
            'Original Title',
            'Original Author',
            '9780451524935',
            2020,
            'Original description'
        );
        $existingBook->setId($bookId);

        $updateData = [
            'title' => 'Updated Title',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($existingBook);

        $this->bookRepository
            ->expects($this->once())
            ->method('update')
            ->willReturn(true);

        $result = $this->useCase->execute($bookId, $updateData);

        $this->assertEquals('Updated Title', $result->getTitle());
        $this->assertEquals('Original Author', $result->getAuthor());
        $this->assertEquals('Original description', $result->getDescription());
    }

    public function testExecuteInvalidatesCacheWhenIsbnExists(): void
    {
        $bookId = 1;
        $existingBook = new Book(
            'Original Title',
            'Original Author',
            '9780451524935'
        );
        $existingBook->setId($bookId);

        $updateData = [
            'title' => 'Updated Title',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($existingBook);

        $this->bookRepository
            ->expects($this->once())
            ->method('update')
            ->willReturn(true);

        $this->cache
            ->expects($this->once())
            ->method('delete')
            ->with('book_isbn_9780451524935');

        $this->useCase->execute($bookId, $updateData);
    }

    public function testExecuteDoesNotInvalidateCacheWhenNoIsbn(): void
    {
        $bookId = 1;
        $existingBook = new Book(
            'Original Title',
            'Original Author'
        );
        $existingBook->setId($bookId);

        $updateData = [
            'title' => 'Updated Title',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findById')
            ->willReturn($existingBook);

        $this->bookRepository
            ->expects($this->once())
            ->method('update')
            ->willReturn(true);

        $this->cache
            ->expects($this->never())
            ->method('delete');

        $this->useCase->execute($bookId, $updateData);
    }
}
