<?php

declare(strict_types=1);

namespace App\Application\Factory;

use App\Domain\Entity\Book;

/**
 * Book Factory
 */
class BookFactory
{
    /**
     * Create a Book entity from request data
     */
    public static function createFromRequest(array $data): Book
    {
        return new Book(
            title: $data['title'] ?? '',
            author: $data['author'] ?? '',
            isbn: $data['isbn'] ?? '',
            publicationYear: isset($data['publication_year']) && $data['publication_year'] !== 0 ? (int)$data['publication_year'] : 0,
            description: $data['description'] ?? '',
            coverUrl: $data['cover_url'] ?? ''
        );
    }

    /**
     * Create a Book entity from API data
     */
    public static function createFromApiData(array $apiData, string $isbn): Book
    {
        return new Book(
            title: $apiData['title'] ?? 'Unknown Title',
            author: isset($apiData['authors'][0]) ? $apiData['authors'][0] : 'Unknown Author',
            isbn: $isbn,
            publicationYear: self::extractYear($apiData['publication_year'] ?? null) ?? 0,
            description: $apiData['description'] ?? '',
            coverUrl: $apiData['cover_url'] ?? ''
        );
    }

    /**
     * Update a Book entity with API data
     */
    public static function updateFromApiData(Book $book, array $apiData): Book
    {
        if (isset($apiData['description']) && empty($book->getDescription())) {
            $book->setDescription($apiData['description']);
        }

        if (isset($apiData['cover_url']) && empty($book->getCoverUrl())) {
            $book->setCoverUrl($apiData['cover_url']);
        }

        if (isset($apiData['publication_year']) && empty($book->getPublicationYear())) {
            $year = self::extractYear($apiData['publication_year']);
            if ($year) {
                $book->setPublicationYear($year);
            }
        }

        return $book;
    }

    /**
     * Extract year from various date formats
     */
    private static function extractYear($dateString): ?int
    {
        if ($dateString === null) {
            return null;
        }

        if (is_numeric($dateString)) {
            return (int)$dateString;
        }

        // Try to extract year from string like "January 1, 2020"
        if (preg_match('/\b(\d{4})\b/', $dateString, $matches)) {
            return (int)$matches[1];
        }

        return null;
    }
}
