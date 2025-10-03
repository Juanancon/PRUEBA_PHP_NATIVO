<?php

declare(strict_types=1);

namespace App\Application\Controller;

use App\Application\UseCase\CreateBookUseCase;
use App\Application\UseCase\UpdateBookUseCase;
use App\Application\UseCase\DeleteBookUseCase;
use App\Application\UseCase\GetBookUseCase;
use App\Application\UseCase\ListBooksUseCase;
use App\Application\UseCase\SearchBooksUseCase;
use App\Domain\Service\LoggerInterface;

/**
 * Book Controller
 */
class BookController extends BaseController
{
    private CreateBookUseCase $createBookUseCase;
    private UpdateBookUseCase $updateBookUseCase;
    private DeleteBookUseCase $deleteBookUseCase;
    private GetBookUseCase $getBookUseCase;
    private ListBooksUseCase $listBooksUseCase;
    private SearchBooksUseCase $searchBooksUseCase;
    private LoggerInterface $logger;

    public function __construct(
        CreateBookUseCase $createBookUseCase,
        UpdateBookUseCase $updateBookUseCase,
        DeleteBookUseCase $deleteBookUseCase,
        GetBookUseCase $getBookUseCase,
        ListBooksUseCase $listBooksUseCase,
        SearchBooksUseCase $searchBooksUseCase,
        LoggerInterface $logger
    ) {
        $this->createBookUseCase = $createBookUseCase;
        $this->updateBookUseCase = $updateBookUseCase;
        $this->deleteBookUseCase = $deleteBookUseCase;
        $this->getBookUseCase = $getBookUseCase;
        $this->listBooksUseCase = $listBooksUseCase;
        $this->searchBooksUseCase = $searchBooksUseCase;
        $this->logger = $logger;
    }

    /**
     * List all books (GET /api/books)
     */
    public function index(): void
    {
        try {
            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $perPage = isset($_GET['per_page']) ? min(100, max(1, (int)$_GET['per_page'])) : 12;
            $offset = ($page - 1) * $perPage;
            $sortBy = $_GET['sort_by'] ?? 'created_at';
            $sortOrder = $_GET['sort_order'] ?? 'DESC';

            $result = $this->listBooksUseCase->execute($perPage, $offset, $sortBy, $sortOrder);

            $this->jsonResponse([
                'success' => true,
                'data' => array_map(fn($book) => $book->toArray(), $result['books']),
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $result['total'],
                    'total_pages' => (int)ceil($result['total'] / $perPage),
                ],
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Failed to list books", ['error' => $e->getMessage()]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get a single book (GET /api/books/{id})
     */
    public function show(int $id): void
    {
        try {
            $book = $this->getBookUseCase->executeById($id);

            if ($book === null) {
                $this->errorResponse("Book not found", 404);
                return;
            }

            $this->jsonResponse([
                'success' => true,
                'data' => $book->toArray(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Failed to get book", [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Create a new book (POST /api/books)
     */
    public function create(): void
    {
        try {
            $data = $this->getJsonInput();

            $this->validateRequired($data, ['title', 'author']);

            $data['title'] = $this->sanitize($data['title']);
            $data['author'] = $this->sanitize($data['author']);
            if (isset($data['isbn'])) {
                $data['isbn'] = $this->sanitize($data['isbn']);
            }
            if (isset($data['description'])) {
                $data['description'] = $this->sanitize($data['description']);
            }

            $book = $this->createBookUseCase->execute($data);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Book created successfully',
                'data' => $book->toArray(),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->errorResponse($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            $this->errorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            $this->logger->error("Failed to create book", ['error' => $e->getMessage()]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Update a book (PUT /api/books/{id})
     */
    public function update(int $id): void
    {
        try {
            $data = $this->getJsonInput();

            if (isset($data['title'])) {
                $data['title'] = $this->sanitize($data['title']);
            }
            if (isset($data['author'])) {
                $data['author'] = $this->sanitize($data['author']);
            }
            if (isset($data['isbn'])) {
                $data['isbn'] = $this->sanitize($data['isbn']);
            }
            if (isset($data['description'])) {
                $data['description'] = $this->sanitize($data['description']);
            }

            $book = $this->updateBookUseCase->execute($id, $data);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Book updated successfully',
                'data' => $book->toArray(),
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->errorResponse($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'not found')) {
                $this->errorResponse($e->getMessage(), 404);
            } else {
                $this->errorResponse($e->getMessage(), 409);
            }
        } catch (\Exception $e) {
            $this->logger->error("Failed to update book", [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Delete a book (DELETE /api/books/{id})
     */
    public function delete(int $id): void
    {
        try {
            $this->deleteBookUseCase->execute($id);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Book deleted successfully',
            ]);
        } catch (\RuntimeException $e) {
            $this->errorResponse($e->getMessage(), 404);
        } catch (\Exception $e) {
            $this->logger->error("Failed to delete book", [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Search books (GET /api/books/search?q=query)
     */
    public function search(): void
    {
        try {
            $query = $_GET['q'] ?? '';

            if (empty($query)) {
                $this->errorResponse("Search query is required", 400);
                return;
            }

            $books = $this->searchBooksUseCase->execute($query);

            $this->jsonResponse([
                'success' => true,
                'data' => array_map(fn($book) => $book->toArray(), $books),
                'count' => count($books),
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Failed to search books", ['error' => $e->getMessage()]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }
}
