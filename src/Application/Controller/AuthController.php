<?php

declare(strict_types=1);

namespace App\Application\Controller;

use App\Application\Service\AuthService;
use App\Domain\Service\LoggerInterface;

/**
 * Authentication Controller
 * Handles user authentication and registration
 */
class AuthController extends BaseController
{
    private AuthService $authService;
    private LoggerInterface $logger;

    public function __construct(AuthService $authService, LoggerInterface $logger)
    {
        $this->authService = $authService;
        $this->logger = $logger;
    }

    /**
     * Login (POST /api/auth/login)
     */
    public function login(): void
    {
        try {
            $data = $this->getJsonInput();

            $this->validateRequired($data, ['username', 'password']);

            $result = $this->authService->login($data['username'], $data['password']);

            if ($result === null) {
                $this->errorResponse('Invalid credentials', 401);
                return;
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Login successful',
                'data' => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->errorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->logger->error("Login error", ['error' => $e->getMessage()]);
            $this->errorResponse('Login failed', 500);
        }
    }

    /**
     * Register (POST /api/auth/register)
     */
    public function register(): void
    {
        try {
            $data = $this->getJsonInput();

            $this->validateRequired($data, ['username', 'email', 'password']);

            // Validate password strength
            if (strlen($data['password']) < 8) {
                throw new \InvalidArgumentException('Password must be at least 8 characters');
            }

            $user = $this->authService->register(
                $data['username'],
                $data['email'],
                $data['password']
            );

            $this->jsonResponse([
                'success' => true,
                'message' => 'Registration successful',
                'data' => $user->toArray(),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->errorResponse($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            $this->errorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            $this->logger->error("Registration error", ['error' => $e->getMessage()]);
            $this->errorResponse('Registration failed', 500);
        }
    }

    /**
     * Get current user (GET /api/auth/me)
     */
    public function me(): void
    {
        try {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
            $token = AuthService::extractTokenFromHeader($authHeader);

            if ($token === null) {
                $this->errorResponse('Token required', 401);
                return;
            }

            $user = $this->authService->getUserFromToken($token);

            if ($user === null) {
                $this->errorResponse('Invalid token', 401);
                return;
            }

            $this->jsonResponse([
                'success' => true,
                'data' => $user->toArray(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Get user error", ['error' => $e->getMessage()]);
            $this->errorResponse('Failed to get user', 500);
        }
    }

    /**
     * Refresh token (POST /api/auth/refresh)
     */
    public function refresh(): void
    {
        try {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
            $token = AuthService::extractTokenFromHeader($authHeader);

            if ($token === null) {
                $this->errorResponse('Token required', 401);
                return;
            }

            $user = $this->authService->getUserFromToken($token);

            if ($user === null) {
                $this->errorResponse('Invalid or expired token', 401);
                return;
            }

            // Generate new token
            $newToken = $this->authService->generateToken($user);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Token refreshed',
                'data' => [
                    'token' => $newToken,
                    'user' => $user->toArray()
                ],
            ]);

            $this->logger->info("Token refreshed for user", ['user_id' => $user->getId()]);
        } catch (\Exception $e) {
            $this->logger->error("Token refresh error", ['error' => $e->getMessage()]);
            $this->errorResponse('Failed to refresh token', 500);
        }
    }
}
