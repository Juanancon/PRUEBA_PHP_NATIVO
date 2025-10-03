<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Entity\Book;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests for Book Entity
 */
class BookTest extends TestCase
{
    public function testCreateBookWithValidData(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935',
            publicationYear: 2020
        );

        $this->assertEquals('Test Book', $book->getTitle());
        $this->assertEquals('Test Author', $book->getAuthor());
        $this->assertEquals('9780451524935', $book->getIsbn());
        $this->assertEquals(2020, $book->getPublicationYear());
    }

    public function testCreateBookWithInvalidIsbn(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid ISBN format');

        new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: 'invalid-isbn'
        );
    }

    public function testCreateBookWithEmptyTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Title cannot be empty');

        new Book(
            title: '',
            author: 'Test Author',
            isbn: '9780451524935'
        );
    }

    public function testCreateBookWithEmptyAuthor(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Author cannot be empty');

        new Book(
            title: 'Test Book',
            author: '',
            isbn: '9780451524935'
        );
    }

    public function testValidIsbn13(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935'
        );

        $this->assertEquals('9780451524935', $book->getIsbn());
    }

    public function testValidIsbn10(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '0451526538'
        );

        $this->assertEquals('0451526538', $book->getIsbn());
    }

    public function testSetInvalidPublicationYear(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid publication year');

        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935'
        );

        $book->setPublicationYear(3000);
    }

    public function testToArray(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935',
            publicationYear: 2020,
            description: 'Test description'
        );

        $array = $book->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('Test Book', $array['title']);
        $this->assertEquals('Test Author', $array['author']);
        $this->assertEquals('9780451524935', $array['isbn']);
        $this->assertEquals(2020, $array['publication_year']);
        $this->assertEquals('Test description', $array['description']);
    }
}
