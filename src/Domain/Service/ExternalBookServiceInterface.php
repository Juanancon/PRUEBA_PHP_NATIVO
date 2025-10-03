<?php

declare(strict_types=1);

namespace App\Domain\Service;

/**
 * External Book Service Interface
 * Defines contract for fetching book data from external APIs
 */
interface ExternalBookServiceInterface
{
    /**
     * Fetch book information by ISBN from external API
     *
     * @return array|null Book data or null if not found
     */
    public function fetchBookByIsbn(string $isbn): ?array;

    /**
     * Search books by title in external API
     *
     * @return array List of books
     */
    public function searchByTitle(string $title): array;

    /**
     * Search books by author in external API
     *
     * @return array List of books
     */
    public function searchByAuthor(string $author): array;
}
