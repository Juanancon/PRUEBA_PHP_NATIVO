<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Book;
use App\Domain\Repository\BookRepositoryInterface;
use App\Infrastructure\Database\Database;
use PDO;
use PDOException;

/**
 * Book Repository Implementation
 * Uses prepared statements to prevent SQL injection
 */
class BookRepository implements BookRepositoryInterface
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    public function findById(int $id): ?Book
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM books WHERE id = :id'
        );

        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function findByIsbn(string $isbn): ?Book
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM books WHERE isbn = :isbn'
        );

        $stmt->execute(['isbn' => $isbn]);
        $row = $stmt->fetch();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function findAll(int $limit = 100, int $offset = 0, string $sortBy = 'created_at', string $sortOrder = 'DESC'): array
    {
        // Whitelist allowed sort columns
        $allowedSortColumns = ['title', 'author', 'created_at', 'updated_at', 'publication_year'];
        $sortColumn = in_array($sortBy, $allowedSortColumns) ? $sortBy : 'created_at';

        // Whitelist allowed sort orders
        $allowedSortOrders = ['ASC', 'DESC'];
        $order = in_array(strtoupper($sortOrder), $allowedSortOrders) ? strtoupper($sortOrder) : 'DESC';

        // Handle NULL values in publication_year - always put them at the end
        if ($sortColumn === 'publication_year') {
            // IS NULL returns 0 for non-NULL, 1 for NULL. ASC puts 0 (non-NULL) first, 1 (NULL) last
            $orderByClause = "ORDER BY {$sortColumn} IS NULL ASC, {$sortColumn} {$order}";
        } else {
            $orderByClause = "ORDER BY {$sortColumn} {$order}";
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM books {$orderByClause} LIMIT :limit OFFSET :offset"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $books = [];
        while ($row = $stmt->fetch()) {
            $books[] = $this->mapRowToEntity($row);
        }

        return $books;
    }

    public function count(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM books');
        return (int)$stmt->fetchColumn();
    }

    public function search(string $query): array
    {
        // Search by title, author, ISBN, publication year, or description
        $stmt = $this->db->prepare(
            'SELECT * FROM books
             WHERE title LIKE ?
                OR author LIKE ?
                OR isbn LIKE ?
                OR description LIKE ?
                OR publication_year = ?
             ORDER BY created_at DESC
             LIMIT 100'
        );

        $searchQuery = '%' . $query . '%';
        // Try to parse year as integer, otherwise use 0 (won't match any year)
        $yearQuery = is_numeric($query) ? (int)$query : 0;

        $stmt->execute([$searchQuery, $searchQuery, $searchQuery, $searchQuery, $yearQuery]);

        $books = [];
        while ($row = $stmt->fetch()) {
            $books[] = $this->mapRowToEntity($row);
        }

        return $books;
    }

    public function save(Book $book): Book
    {
        try {
            // Check for duplicate ISBN only if ISBN is not empty
            if ($book->getIsbn() !== '' && $this->existsByIsbn($book->getIsbn())) {
                throw new \RuntimeException('Book with this ISBN already exists');
            }

            $stmt = $this->db->prepare(
                'INSERT INTO books (title, author, isbn, publication_year, description, cover_url)
                 VALUES (:title, :author, :isbn, :publication_year, :description, :cover_url)'
            );

            $stmt->execute([
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'isbn' => $book->getIsbn() !== '' ? $book->getIsbn() : null,
                'publication_year' => $book->getPublicationYear(),
                'description' => $book->getDescription(),
                'cover_url' => $book->getCoverUrl(),
            ]);

            $book->setId((int)$this->db->lastInsertId());

            return $book;
        } catch (PDOException $e) {
            throw new \RuntimeException('Failed to save book: ' . $e->getMessage());
        }
    }

    public function update(Book $book): bool
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE books
                 SET title = :title,
                     author = :author,
                     isbn = :isbn,
                     publication_year = :publication_year,
                     description = :description,
                     cover_url = :cover_url,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );

            return $stmt->execute([
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'isbn' => $book->getIsbn() !== '' ? $book->getIsbn() : null,
                'publication_year' => $book->getPublicationYear(),
                'description' => $book->getDescription(),
                'cover_url' => $book->getCoverUrl(),
            ]);
        } catch (PDOException $e) {
            throw new \RuntimeException('Failed to update book: ' . $e->getMessage());
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM books WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function existsByIsbn(string $isbn): bool
    {
        // Empty ISBN should not be considered as existing
        if ($isbn === '') {
            return false;
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM books WHERE isbn = :isbn');
        $stmt->execute(['isbn' => $isbn]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Map database row to Book entity
     */
    private function mapRowToEntity(array $row): Book
    {
        return new Book(
            title: $row['title'],
            author: $row['author'],
            isbn: $row['isbn'] ?? '',
            publicationYear: $row['publication_year'] ? (int)$row['publication_year'] : 0,
            description: $row['description'] ?? '',
            coverUrl: $row['cover_url'] ?? '',
            id: (int)$row['id'],
            createdAt: $row['created_at'] ? new \DateTimeImmutable($row['created_at']) : null,
            updatedAt: $row['updated_at'] ? new \DateTimeImmutable($row['updated_at']) : null
        );
    }
}
