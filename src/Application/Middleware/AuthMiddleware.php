<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use App\Application\Service\AuthService;
use App\Domain\Service\LoggerInterface;

/**
 * Authentication Middleware
 * Validates JWT token and sets authenticated user
 */
class AuthMiddleware
{
    private AuthService $authService;
    private LoggerInterface $logger;

    public function __construct(AuthService $authService, LoggerInterface $logger)
    {
        $this->authService = $authService;
        $this->logger = $logger;
    }

    /**
     * Handle authentication
     *
     * @return array|null Returns user data if authenticated, null otherwise
     */
    public function handle(): ?array
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

        if ($authHeader === null) {
            $this->logger->warning("Missing authorization header");
            return null;
        }

        $token = AuthService::extractTokenFromHeader($authHeader);

        if ($token === null) {
            $this->logger->warning("Invalid authorization header format");
            return null;
        }

        $userData = $this->authService->validateToken($token);

        if ($userData === null) {
            $this->logger->warning("Invalid or expired token");
            return null;
        }

        $this->logger->debug("User authenticated", ['user_id' => $userData['user_id']]);

        return $userData;
    }

    /**
     * Require authentication or return 401 response
     */
    public function requireAuth(): array
    {
        $userData = $this->handle();

        if ($userData === null) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Unauthorized',
                'message' => 'Authentication required',
            ]);
            exit;
        }

        return $userData;
    }
}
