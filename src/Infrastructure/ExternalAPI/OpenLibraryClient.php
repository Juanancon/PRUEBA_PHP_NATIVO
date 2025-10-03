<?php

declare(strict_types=1);

namespace App\Infrastructure\ExternalAPI;

use App\Domain\Service\ExternalBookServiceInterface;
use App\Domain\Service\LoggerInterface;
use App\Domain\Service\CacheInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Open Library API Client
 */
class OpenLibraryClient implements ExternalBookServiceInterface
{
    private Client $httpClient;
    private LoggerInterface $logger;
    private CacheInterface $cache;
    private string $baseUrl;
    private int $cacheTtl;

    public function __construct(
        LoggerInterface $logger,
        CacheInterface $cache,
        ?string $baseUrl = null,
        ?int $cacheTtl = null
    ) {
        $this->logger = $logger;
        $this->cache = $cache;
        $this->baseUrl = $baseUrl ?? (getenv('OPEN_LIBRARY_API_URL') ?: 'https://openlibrary.org/api/books');
        $this->cacheTtl = $cacheTtl ?? (int)(getenv('CACHE_TTL') ?: 3600);

        $this->httpClient = new Client([
            'timeout' => 10,
            'connect_timeout' => 5,
            'headers' => [
                'User-Agent' => 'BookManager/1.0',
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function fetchBookByIsbn(string $isbn): ?array
    {
        $cacheKey = "book_isbn_{$isbn}";

        // Check cache first
        if ($this->cache->has($cacheKey)) {
            $this->logger->info("Fetching book from cache", ['isbn' => $isbn]);
            return $this->cache->get($cacheKey);
        }

        try {
            $this->logger->info("Fetching book from Open Library API", ['isbn' => $isbn]);

            $response = $this->httpClient->request('GET', $this->baseUrl, [
                'query' => [
                    'bibkeys' => "ISBN:{$isbn}",
                    'format' => 'json',
                    'jscmd' => 'data',
                ],
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                $this->logger->error("API request failed", [
                    'isbn' => $isbn,
                    'status_code' => $statusCode,
                ]);
                return null;
            }

            $data = json_decode($response->getBody()->getContents(), true);
            $bookKey = "ISBN:{$isbn}";

            if (!isset($data[$bookKey])) {
                $this->logger->warning("Book not found in Open Library", ['isbn' => $isbn]);
                return null;
            }

            $bookData = $this->normalizeBookData($data[$bookKey]);

            // Cache the result
            $this->cache->set($cacheKey, $bookData, $this->cacheTtl);

            $this->logger->info("Book fetched successfully", ['isbn' => $isbn]);

            return $bookData;
        } catch (GuzzleException $e) {
            $this->logger->error("Failed to fetch book from API", [
                'isbn' => $isbn,
                'error' => $e->getMessage(),
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error("Unexpected error fetching book", [
                'isbn' => $isbn,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function searchByTitle(string $title): array
    {
        $cacheKey = "search_title_" . md5($title);

        if ($this->cache->has($cacheKey)) {
            $this->logger->info("Fetching search results from cache", ['title' => $title]);
            return $this->cache->get($cacheKey);
        }

        try {
            $this->logger->info("Searching books by title in Open Library", ['title' => $title]);

            $response = $this->httpClient->request('GET', 'https://openlibrary.org/search.json', [
                'query' => [
                    'title' => $title,
                    'limit' => 10,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $books = $this->normalizeSearchResults($data);

            $this->cache->set($cacheKey, $books, $this->cacheTtl);

            return $books;
        } catch (GuzzleException $e) {
            $this->logger->error("Failed to search books by title", [
                'title' => $title,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    public function searchByAuthor(string $author): array
    {
        $cacheKey = "search_author_" . md5($author);

        if ($this->cache->has($cacheKey)) {
            $this->logger->info("Fetching search results from cache", ['author' => $author]);
            return $this->cache->get($cacheKey);
        }

        try {
            $this->logger->info("Searching books by author in Open Library", ['author' => $author]);

            $response = $this->httpClient->request('GET', 'https://openlibrary.org/search.json', [
                'query' => [
                    'author' => $author,
                    'limit' => 10,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $books = $this->normalizeSearchResults($data);

            $this->cache->set($cacheKey, $books, $this->cacheTtl);

            return $books;
        } catch (GuzzleException $e) {
            $this->logger->error("Failed to search books by author", [
                'author' => $author,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Normalize book data from Open Library format
     */
    private function normalizeBookData(array $data): array
    {
        return [
            'title' => $data['title'] ?? null,
            'authors' => isset($data['authors']) ? array_column($data['authors'], 'name') : [],
            'description' => $data['notes'] ?? $data['subtitle'] ?? null,
            'cover_url' => $data['cover']['large'] ?? $data['cover']['medium'] ?? $data['cover']['small'] ?? null,
            'publication_year' => $data['publish_date'] ?? null,
            'publishers' => $data['publishers'] ?? [],
            'isbn' => isset($data['identifiers']['isbn_13'][0]) ? $data['identifiers']['isbn_13'][0] :
                      (isset($data['identifiers']['isbn_10'][0]) ? $data['identifiers']['isbn_10'][0] : null),
        ];
    }

    /**
     * Normalize search results from Open Library format
     */
    private function normalizeSearchResults(array $data): array
    {
        if (!isset($data['docs'])) {
            return [];
        }

        $books = [];
        foreach ($data['docs'] as $doc) {
            $books[] = [
                'title' => $doc['title'] ?? null,
                'author' => $doc['author_name'][0] ?? null,
                'isbn' => $doc['isbn'][0] ?? null,
                'publication_year' => $doc['first_publish_year'] ?? null,
                'cover_url' => isset($doc['cover_i'])
                    ? "https://covers.openlibrary.org/b/id/{$doc['cover_i']}-L.jpg"
                    : null,
            ];
        }

        return $books;
    }
}
