<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\UseCase\CreateBookUseCase;
use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Domain\Service\ExternalBookServiceInterface;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class CreateBookUseCaseTest extends TestCase
{
    private BookRepositoryInterface $bookRepository;
    private ExternalBookServiceInterface $externalService;
    private LoggerInterface $logger;
    private CreateBookUseCase $useCase;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepositoryInterface::class);
        $this->externalService = $this->createMock(ExternalBookServiceInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->useCase = new CreateBookUseCase(
            $this->bookRepository,
            $this->externalService,
            $this->logger
        );
    }

    public function testExecuteCreatesBookSuccessfully(): void
    {
        $data = [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '9780451524935',
            'publication_year' => 2023,
            'description' => 'A test book',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('existsByIsbn')
            ->with('9780451524935')
            ->willReturn(false);

        $this->bookRepository
            ->expects($this->once())
            ->method('save')
            ->willReturnCallback(function (Book $book) {
                $book->setId(1);
                return $book;
            });

        $result = $this->useCase->execute($data);

        $this->assertInstanceOf(Book::class, $result);
        $this->assertEquals('Test Book', $result->getTitle());
        $this->assertEquals('Test Author', $result->getAuthor());
        $this->assertEquals('9780451524935', $result->getIsbn());
    }

    public function testExecuteThrowsExceptionWhenIsbnExists(): void
    {
        $data = [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '9780451524935',
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('existsByIsbn')
            ->with('9780451524935')
            ->willReturn(true);

        $this->bookRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Book with ISBN 9780451524935 already exists');

        $this->useCase->execute($data);
    }


    public function testExecuteWithoutIsbn(): void
    {
        $data = [
            'title' => 'Test Book',
            'author' => 'Test Author',
        ];

        $this->bookRepository
            ->expects($this->never())
            ->method('existsByIsbn');

        $this->bookRepository
            ->expects($this->once())
            ->method('save')
            ->willReturnCallback(function (Book $book) {
                $book->setId(1);
                return $book;
            });

        $result = $this->useCase->execute($data);

        $this->assertInstanceOf(Book::class, $result);
        $this->assertEquals('', $result->getIsbn());
    }

}
