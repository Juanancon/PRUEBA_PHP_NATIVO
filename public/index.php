<?php

declare(strict_types=1);

// Enable error reporting (disable in production)
if (getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load configuration
require_once __DIR__ . '/../config/config.php';
Config::load();

// Load dependency injection container
$container = require_once __DIR__ . '/../config/container.php';

// Import Router
use App\Application\Router;

// Create router
$router = new Router();

$allowedOrigins = [
    'http://localhost:8000',
    'http://127.0.0.1:8000',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (getenv('APP_ENV') === 'development' || in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . ($origin ?: '*'));
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Global middleware for rate limiting
$router->addMiddleware(function() use ($container) {
    $rateLimitMiddleware = $container->get('rateLimitMiddleware');
    $rateLimitMiddleware->requireCheck();
});

// Public routes
$router->post('/api/auth/login', function() use ($container) {
    $controller = $container->get('authController');
    $controller->login();
});

$router->post('/api/auth/register', function() use ($container) {
    $controller = $container->get('authController');
    $controller->register();
});

// Protected routes (require authentication)
$authMiddleware = function() use ($container) {
    $middleware = $container->get('authMiddleware');
    $middleware->requireAuth();
};

$csrfMiddleware = function() use ($container) {
    $middleware = $container->get('csrfMiddleware');
    $middleware->requireValidToken();
};

$router->get('/api/auth/me', function() use ($container) {
    $controller = $container->get('authController');
    $controller->me();
}, [$authMiddleware]);

$router->post('/api/auth/refresh', function() use ($container) {
    $controller = $container->get('authController');
    $controller->refresh();
}, [$authMiddleware]);

// CSRF token endpoint
$router->get('/api/csrf-token', function() use ($container) {
    $csrf = $container->get('csrfMiddleware');
    $token = $csrf->getToken() ?? $csrf->generateToken();
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'token' => $token]);
});

// Book routes
$router->get('/api/books', function() use ($container) {
    $controller = $container->get('bookController');
    $controller->index();
});

$router->get('/api/books/search', function() use ($container) {
    $controller = $container->get('bookController');
    $controller->search();
});

$router->get('/api/books/{id}', function($id) use ($container) {
    $controller = $container->get('bookController');
    $controller->show((int)$id);
});

$router->post('/api/books', function() use ($container) {
    $controller = $container->get('bookController');
    $controller->create();
}, [$authMiddleware, $csrfMiddleware]);

$router->put('/api/books/{id}', function($id) use ($container) {
    $controller = $container->get('bookController');
    $controller->update((int)$id);
}, [$authMiddleware, $csrfMiddleware]);

$router->delete('/api/books/{id}', function($id) use ($container) {
    $controller = $container->get('bookController');
    $controller->delete((int)$id);
}, [$authMiddleware, $csrfMiddleware]);

// Upload routes
$router->post('/api/upload/cover', function() use ($container) {
    $controller = $container->get('uploadController');
    $controller->uploadCover();
}, [$authMiddleware, $csrfMiddleware]);

// Health check endpoint
$router->get('/api/health', function() {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'status' => 'healthy',
        'timestamp' => time(),
    ]);
});

// Dispatch the request
try {
    $router->dispatch();
} catch (\Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Internal Server Error',
        'message' => getenv('APP_DEBUG') === 'true' ? $e->getMessage() : 'An error occurred',
    ]);
}
