<?php

declare(strict_types=1);

use App\Infrastructure\Database\Database;
use App\Infrastructure\Repository\BookRepository;
use App\Infrastructure\Repository\UserRepository;
use App\Infrastructure\ExternalAPI\OpenLibraryClient;
use App\Infrastructure\Logger\FileLogger;
use App\Infrastructure\Cache\FileCache;
use App\Application\Service\AuthService;
use App\Application\UseCase\CreateBookUseCase;
use App\Application\UseCase\UpdateBookUseCase;
use App\Application\UseCase\DeleteBookUseCase;
use App\Application\UseCase\GetBookUseCase;
use App\Application\UseCase\ListBooksUseCase;
use App\Application\UseCase\SearchBooksUseCase;
use App\Application\Controller\BookController;
use App\Application\Controller\AuthController;
use App\Application\Controller\UploadController;
use App\Application\Middleware\AuthMiddleware;
use App\Application\Middleware\RateLimitMiddleware;
use App\Application\Middleware\CsrfMiddleware;

/**
 * Dependency Injection Container
 * Simple container for managing dependencies
 */
class Container
{
    private array $services = [];

    public function set(string $name, callable $resolver): void
    {
        $this->services[$name] = $resolver;
    }

    public function get(string $name)
    {
        if (!isset($this->services[$name])) {
            throw new \Exception("Service '{$name}' not found");
        }

        return $this->services[$name]($this);
    }
}

// Create container
$container = new Container();

// Register infrastructure services
$container->set('database', fn() => Database::getInstance());

$container->set('logger', fn() => new FileLogger());

$container->set('cache', fn() => new FileCache());

$container->set('externalBookService', fn($c) => new OpenLibraryClient(
    $c->get('logger'),
    $c->get('cache')
));

// Register repositories
$container->set('bookRepository', fn($c) => new BookRepository($c->get('database')));

$container->set('userRepository', fn($c) => new UserRepository($c->get('database')));

// Register services
$container->set('authService', fn($c) => new AuthService(
    $c->get('userRepository'),
    $c->get('logger')
));

// Register use cases
$container->set('createBookUseCase', fn($c) => new CreateBookUseCase(
    $c->get('bookRepository'),
    $c->get('externalBookService'),
    $c->get('logger')
));

$container->set('updateBookUseCase', fn($c) => new UpdateBookUseCase(
    $c->get('bookRepository'),
    $c->get('externalBookService'),
    $c->get('logger'),
    $c->get('cache')
));

$container->set('deleteBookUseCase', fn($c) => new DeleteBookUseCase(
    $c->get('bookRepository'),
    $c->get('logger'),
    $c->get('cache')
));

$container->set('getBookUseCase', fn($c) => new GetBookUseCase(
    $c->get('bookRepository'),
    $c->get('logger')
));

$container->set('listBooksUseCase', fn($c) => new ListBooksUseCase(
    $c->get('bookRepository'),
    $c->get('logger')
));

$container->set('searchBooksUseCase', fn($c) => new SearchBooksUseCase(
    $c->get('bookRepository'),
    $c->get('logger')
));

// Register middlewares
$container->set('authMiddleware', fn($c) => new AuthMiddleware(
    $c->get('authService'),
    $c->get('logger')
));

$container->set('rateLimitMiddleware', fn($c) => new RateLimitMiddleware(
    $c->get('database'),
    $c->get('logger')
));

$container->set('csrfMiddleware', fn($c) => new CsrfMiddleware(
    $c->get('logger')
));

// Register controllers
$container->set('bookController', fn($c) => new BookController(
    $c->get('createBookUseCase'),
    $c->get('updateBookUseCase'),
    $c->get('deleteBookUseCase'),
    $c->get('getBookUseCase'),
    $c->get('listBooksUseCase'),
    $c->get('searchBooksUseCase'),
    $c->get('logger')
));

$container->set('authController', fn($c) => new AuthController(
    $c->get('authService'),
    $c->get('logger')
));

$container->set('uploadController', fn($c) => new UploadController(
    $c->get('logger')
));

return $container;
