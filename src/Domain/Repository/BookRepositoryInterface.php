<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Book;

/**
 * Book Repository Interface
 */
interface BookRepositoryInterface
{
    /**
     * Find a book by ID
     */
    public function findById(int $id): ?Book;

    /**
     * Find a book by ISBN
     */
    public function findByIsbn(string $isbn): ?Book;

    /**
     * Find all books with pagination and sorting
     */
    public function findAll(
        int $limit = 100,
        int $offset = 0,
        string $sortBy = 'created_at',
        string $sortOrder = 'DESC'
    ): array;

    /**
     * Search books by title or author
     */
    public function search(string $query): array;

    /**
     * Save a new book
     */
    public function save(Book $book): Book;

    /**
     * Update an existing book
     */
    public function update(Book $book): bool;

    /**
     * Delete a book by ID
     */
    public function delete(int $id): bool;

    /**
     * Check if a book exists by ISBN
     */
    public function existsByIsbn(string $isbn): bool;

    /**
     * Count total number of books
     */
    public function count(): int;
}
