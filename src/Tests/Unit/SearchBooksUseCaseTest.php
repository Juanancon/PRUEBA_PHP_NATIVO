<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\SearchBooksUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class SearchBooksUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;
    private SearchBooksUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->useCase = new SearchBooksUseCase(
            $this->bookRepository,
            $this->logger
        );
    }

    public function testExecuteReturnsMatchingBooks(): void
    {
        $query = 'Test';
        $books = [
            $this->createBook(1, 'Test Book One'),
            $this->createBook(2, 'Another Test Book'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('search')
            ->with($query)
            ->willReturn($books);

        $result = $this->useCase->execute($query);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertInstanceOf(Book::class, $result[0]);
    }

    public function testExecuteReturnsEmptyArrayWhenNoMatches(): void
    {
        $query = 'NonexistentBook';

        $this->bookRepository
            ->expects($this->once())
            ->method('search')
            ->with($query)
            ->willReturn([]);

        $result = $this->useCase->execute($query);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testExecuteReturnsEmptyArrayForEmptyQuery(): void
    {
        $query = '';

        $this->bookRepository
            ->expects($this->never())
            ->method('search');

        $result = $this->useCase->execute($query);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testExecuteReturnsEmptyArrayForWhitespaceQuery(): void
    {
        $query = '   ';

        $this->bookRepository
            ->expects($this->never())
            ->method('search');

        $result = $this->useCase->execute($query);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testExecuteLogsSearchInformation(): void
    {
        $query = 'Test';
        $books = [
            $this->createBook(1, 'Test Book'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('search')
            ->willReturn($books);

        $this->logger
            ->expects($this->exactly(2))
            ->method('info');

        $this->useCase->execute($query);
    }

    public function testExecuteHandlesSpecialCharactersInQuery(): void
    {
        $query = 'Test & Special <Characters>';
        $books = [];

        $this->bookRepository
            ->expects($this->once())
            ->method('search')
            ->with($query)
            ->willReturn($books);

        $result = $this->useCase->execute($query);

        $this->assertIsArray($result);
    }

    private function createBook(int $id, string $title): Book
    {
        $book = new Book(
            $title,
            'Test Author',
            '',
            2023,
            'Test description'
        );
        $book->setId($id);
        return $book;
    }
}
