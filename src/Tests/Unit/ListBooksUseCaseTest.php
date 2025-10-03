<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\ListBooksUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class ListBooksUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private LoggerInterface $logger;
    private ListBooksUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->useCase = new ListBooksUseCase(
            $this->bookRepository,
            $this->logger
        );
    }

    public function testExecuteReturnsBooksAndTotal(): void
    {
        $books = [
            $this->createBook(1, 'Book 1'),
            $this->createBook(2, 'Book 2'),
            $this->createBook(3, 'Book 3'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->with(100, 0, 'created_at', 'DESC')
            ->willReturn($books);

        $this->bookRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(3);

        $result = $this->useCase->execute();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('books', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(3, $result['books']);
        $this->assertEquals(3, $result['total']);
    }

    public function testExecuteWithCustomPagination(): void
    {
        $books = [
            $this->createBook(11, 'Book 11'),
            $this->createBook(12, 'Book 12'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->with(2, 10, 'created_at', 'DESC')
            ->willReturn($books);

        $this->bookRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(25);

        $result = $this->useCase->execute(2, 10);

        $this->assertCount(2, $result['books']);
        $this->assertEquals(25, $result['total']);
    }

    public function testExecuteWithCustomSorting(): void
    {
        $books = [
            $this->createBook(1, 'Alpha Book'),
            $this->createBook(2, 'Beta Book'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->with(100, 0, 'title', 'ASC')
            ->willReturn($books);

        $this->bookRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(2);

        $result = $this->useCase->execute(100, 0, 'title', 'ASC');

        $this->assertCount(2, $result['books']);
    }

    public function testExecuteReturnsEmptyArrayWhenNoBooks(): void
    {
        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn([]);

        $this->bookRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $result = $this->useCase->execute();

        $this->assertIsArray($result);
        $this->assertEmpty($result['books']);
        $this->assertEquals(0, $result['total']);
    }

    public function testExecuteLogsDebugInformation(): void
    {
        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn([]);

        $this->bookRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $this->logger
            ->expects($this->once())
            ->method('debug')
            ->with('Listing books', [
                'limit' => 50,
                'offset' => 10,
                'sortBy' => 'title',
                'sortOrder' => 'ASC',
            ]);

        $this->useCase->execute(50, 10, 'title', 'ASC');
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
