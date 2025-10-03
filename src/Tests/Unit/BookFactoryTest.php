<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Factory\BookFactory;
use App\Domain\Entity\Book;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests for Book Factory
 */
class BookFactoryTest extends TestCase
{
    public function testCreateFromRequest(): void
    {
        $data = [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'isbn' => '9780451524935',
            'publication_year' => 2020,
            'description' => 'Test description',
        ];

        $book = BookFactory::createFromRequest($data);

        $this->assertInstanceOf(Book::class, $book);
        $this->assertEquals('Test Book', $book->getTitle());
        $this->assertEquals('Test Author', $book->getAuthor());
        $this->assertEquals('9780451524935', $book->getIsbn());
        $this->assertEquals(2020, $book->getPublicationYear());
        $this->assertEquals('Test description', $book->getDescription());
    }

    public function testCreateFromApiData(): void
    {
        $apiData = [
            'title' => 'API Book',
            'authors' => ['API Author'],
            'publication_year' => '2021',
            'description' => 'API description',
            'cover_url' => 'https://example.com/cover.jpg',
        ];

        $book = BookFactory::createFromApiData($apiData, '9780451524935');

        $this->assertInstanceOf(Book::class, $book);
        $this->assertEquals('API Book', $book->getTitle());
        $this->assertEquals('API Author', $book->getAuthor());
        $this->assertEquals('9780451524935', $book->getIsbn());
        $this->assertEquals(2021, $book->getPublicationYear());
        $this->assertEquals('API description', $book->getDescription());
        $this->assertEquals('https://example.com/cover.jpg', $book->getCoverUrl());
    }

    public function testUpdateFromApiData(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935'
        );

        $apiData = [
            'description' => 'Updated description from API',
            'cover_url' => 'https://example.com/cover.jpg',
            'publication_year' => 2022,
        ];

        $updatedBook = BookFactory::updateFromApiData($book, $apiData);

        $this->assertEquals('Updated description from API', $updatedBook->getDescription());
        $this->assertEquals('https://example.com/cover.jpg', $updatedBook->getCoverUrl());
        $this->assertEquals(2022, $updatedBook->getPublicationYear());
    }

    public function testUpdateFromApiDataDoesNotOverrideExistingData(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935',
            description: 'Existing description'
        );

        $apiData = [
            'description' => 'New description from API',
        ];

        $updatedBook = BookFactory::updateFromApiData($book, $apiData);

        // Should keep existing description
        $this->assertEquals('Existing description', $updatedBook->getDescription());
    }
}
