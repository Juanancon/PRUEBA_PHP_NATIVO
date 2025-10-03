<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use App\Domain\Service\LoggerInterface;

/**
 * CSRF Protection Middleware
 * Protects against Cross-Site Request Forgery attacks
 */
class CsrfMiddleware
{
    private LoggerInterface $logger;
    private string $tokenKey = 'csrf_token';

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Generate CSRF token
     */
    public function generateToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = bin2hex(random_bytes(32));
        $_SESSION[$this->tokenKey] = $token;

        return $token;
    }

    /**
     * Get current CSRF token
     */
    public function getToken(): ?string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return $_SESSION[$this->tokenKey] ?? null;
    }

    /**
     * Validate CSRF token
     */
    public function validateToken(?string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $sessionToken = $_SESSION[$this->tokenKey] ?? null;

        if ($sessionToken === null || $token === null) {
            $this->logger->warning("CSRF token missing");
            return false;
        }

        if (!hash_equals($sessionToken, $token)) {
            $this->logger->warning("CSRF token mismatch");
            return false;
        }

        return true;
    }

    /**
     * Validate CSRF token from request
     */
    public function validateFromRequest(): bool
    {
        // Get token from header or body
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

        return $this->validateToken($token);
    }

    /**
     * Require valid CSRF token or return 403 response
     */
    public function requireValidToken(): void
    {
        if (!$this->validateFromRequest()) {
            http_response_code(403);
            echo json_encode([
                'error' => 'Forbidden',
                'message' => 'Invalid CSRF token',
            ]);
            exit;
        }
    }
}
