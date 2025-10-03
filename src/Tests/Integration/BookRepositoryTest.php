<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Domain\Entity\Book;
use App\Infrastructure\Database\Database;
use App\Infrastructure\Repository\BookRepository;
use PHPUnit\Framework\TestCase;

/**
 * Integration Tests for Book Repository
 * Requires database connection
 */
class BookRepositoryTest extends TestCase
{
    private BookRepository $repository;
    private Database $database;

    protected function setUp(): void
    {
        $this->database = Database::getInstance();
        $this->repository = new BookRepository($this->database);

        // Clean up test data
        $this->cleanUp();
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
    }

    private function cleanUp(): void
    {
        $pdo = $this->database->getConnection();
        $pdo->exec("DELETE FROM books WHERE isbn IN ('9780132350884', '9780451524935', '9780307474728', '9780316769174', '9781234567897', '9780140283334', '9780141439518', '9780141439600')");
    }

    public function testSaveBook(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780132350884',
            publicationYear: 2020
        );

        $savedBook = $this->repository->save($book);

        $this->assertNotNull($savedBook->getId());
        $this->assertEquals('Test Book', $savedBook->getTitle());
    }

    public function testFindById(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780451524935'
        );

        $savedBook = $this->repository->save($book);
        $foundBook = $this->repository->findById($savedBook->getId());

        $this->assertNotNull($foundBook);
        $this->assertEquals($savedBook->getId(), $foundBook->getId());
        $this->assertEquals('Test Book', $foundBook->getTitle());
    }

    public function testFindByIsbn(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780307474728'
        );

        $this->repository->save($book);
        $foundBook = $this->repository->findByIsbn('9780307474728');

        $this->assertNotNull($foundBook);
        $this->assertEquals('9780307474728', $foundBook->getIsbn());
    }

    public function testUpdateBook(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780316769174'
        );

        $savedBook = $this->repository->save($book);
        $savedBook->setTitle('Updated Title');

        $updated = $this->repository->update($savedBook);
        $this->assertTrue($updated);

        $foundBook = $this->repository->findById($savedBook->getId());
        $this->assertEquals('Updated Title', $foundBook->getTitle());
    }

    public function testDeleteBook(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9781234567897'
        );

        $savedBook = $this->repository->save($book);
        $deleted = $this->repository->delete($savedBook->getId());

        $this->assertTrue($deleted);

        $foundBook = $this->repository->findById($savedBook->getId());
        $this->assertNull($foundBook);
    }

    public function testExistsByIsbn(): void
    {
        $book = new Book(
            title: 'Test Book',
            author: 'Test Author',
            isbn: '9780140283334'
        );

        $this->assertFalse($this->repository->existsByIsbn('9780140283334'));

        $this->repository->save($book);

        $this->assertTrue($this->repository->existsByIsbn('9780140283334'));
    }

    public function testSearch(): void
    {
        $book1 = new Book(
            title: 'Test Book One',
            author: 'Test Author',
            isbn: '9780141439518'
        );

        $book2 = new Book(
            title: 'Another Test',
            author: 'Different Author',
            isbn: '9780141439600'
        );

        $this->repository->save($book1);
        $this->repository->save($book2);

        $results = $this->repository->search('Test Book');

        $this->assertGreaterThan(0, count($results));
        $this->assertContains('Test Book One', array_map(fn($b) => $b->getTitle(), $results));
    }
}
