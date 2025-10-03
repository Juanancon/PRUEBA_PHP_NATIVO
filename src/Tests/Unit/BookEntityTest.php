<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Entity\Book;
use PHPUnit\Framework\TestCase;

class BookEntityTest extends TestCase
{
    public function testConstructorCreatesBookWithRequiredFields(): void
    {
        $book = new Book('Test Title', 'Test Author');

        $this->assertEquals('Test Title', $book->getTitle());
        $this->assertEquals('Test Author', $book->getAuthor());
        $this->assertEquals('', $book->getIsbn());
        $this->assertEquals(0, $book->getPublicationYear());
    }

    public function testConstructorCreatesBookWithAllFields(): void
    {
        $book = new Book(
            'Test Title',
            'Test Author',
            '9780451524935',
            2023,
            'Test description',
            'http://example.com/cover.jpg'
        );

        $this->assertEquals('Test Title', $book->getTitle());
        $this->assertEquals('Test Author', $book->getAuthor());
        $this->assertEquals('9780451524935', $book->getIsbn());
        $this->assertEquals(2023, $book->getPublicationYear());
        $this->assertEquals('Test description', $book->getDescription());
        $this->assertEquals('http://example.com/cover.jpg', $book->getCoverUrl());
    }

    public function testSetIdUpdatesBookId(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setId(42);

        $this->assertEquals(42, $book->getId());
    }

    public function testSetTitleUpdatesTitle(): void
    {
        $book = new Book('Original Title', 'Test Author');
        $book->setTitle('Updated Title');

        $this->assertEquals('Updated Title', $book->getTitle());
    }

    public function testSetTitleThrowsExceptionForEmptyString(): void
    {
        $book = new Book('Original Title', 'Test Author');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Title cannot be empty');

        $book->setTitle('');
    }

    public function testSetTitleThrowsExceptionForWhitespaceString(): void
    {
        $book = new Book('Original Title', 'Test Author');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Title cannot be empty');

        $book->setTitle('   ');
    }

    public function testSetAuthorUpdatesAuthor(): void
    {
        $book = new Book('Test Title', 'Original Author');
        $book->setAuthor('Updated Author');

        $this->assertEquals('Updated Author', $book->getAuthor());
    }

    public function testSetAuthorThrowsExceptionForEmptyString(): void
    {
        $book = new Book('Test Title', 'Original Author');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Author cannot be empty');

        $book->setAuthor('');
    }

    public function testSetIsbnAcceptsValidIsbn13(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setIsbn('9780451524935');

        $this->assertEquals('9780451524935', $book->getIsbn());
    }

    public function testSetIsbnAcceptsEmptyString(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setIsbn('');

        $this->assertEquals('', $book->getIsbn());
    }

    public function testSetIsbnThrowsExceptionForInvalidFormat(): void
    {
        $book = new Book('Test Title', 'Test Author');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid ISBN format');

        $book->setIsbn('invalid-isbn');
    }

    public function testSetPublicationYearUpdatesYear(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setPublicationYear(2023);

        $this->assertEquals(2023, $book->getPublicationYear());
    }

    public function testSetDescriptionUpdatesDescription(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setDescription('New description');

        $this->assertEquals('New description', $book->getDescription());
    }

    public function testSetCoverUrlUpdatesCoverUrl(): void
    {
        $book = new Book('Test Title', 'Test Author');
        $book->setCoverUrl('http://example.com/new-cover.jpg');

        $this->assertEquals('http://example.com/new-cover.jpg', $book->getCoverUrl());
    }

    public function testToArrayReturnsCorrectStructure(): void
    {
        $book = new Book(
            'Test Title',
            'Test Author',
            '9780451524935',
            2023,
            'Test description',
            'http://example.com/cover.jpg'
        );
        $book->setId(1);

        $array = $book->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('id', $array);
        $this->assertArrayHasKey('title', $array);
        $this->assertArrayHasKey('author', $array);
        $this->assertArrayHasKey('isbn', $array);
        $this->assertArrayHasKey('publication_year', $array);
        $this->assertArrayHasKey('description', $array);
        $this->assertArrayHasKey('cover_url', $array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('Test Title', $array['title']);
    }

    public function testTitleIsTrimmed(): void
    {
        $book = new Book('  Trimmed Title  ', 'Test Author');

        $this->assertEquals('Trimmed Title', $book->getTitle());
    }

    public function testAuthorIsTrimmed(): void
    {
        $book = new Book('Test Title', '  Trimmed Author  ');

        $this->assertEquals('Trimmed Author', $book->getAuthor());
    }
}
