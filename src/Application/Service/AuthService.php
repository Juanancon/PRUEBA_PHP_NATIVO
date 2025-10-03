<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Authentication Service
 * Handles JWT token generation and validation
 */
class AuthService
{
    private UserRepositoryInterface $userRepository;
    private LoggerInterface $logger;
    private string $jwtSecret;
    private int $jwtExpiration;

    public function __construct(
        UserRepositoryInterface $userRepository,
        LoggerInterface $logger,
        ?string $jwtSecret = null,
        ?int $jwtExpiration = null
    ) {
        $this->userRepository = $userRepository;
        $this->logger = $logger;
        $this->jwtSecret = $jwtSecret ?? (getenv('JWT_SECRET') ?: 'change-this-secret-key');
        $this->jwtExpiration = $jwtExpiration ?? (int)(getenv('JWT_EXPIRATION') ?: 3600);
    }

    /**
     * Authenticate user and generate JWT token
     */
    public function login(string $username, string $password): ?array
    {
        $this->logger->info("Login attempt", ['username' => $username]);

        $user = $this->userRepository->findByUsername($username);

        if ($user === null) {
            $this->logger->warning("User not found", ['username' => $username]);
            return null;
        }

        if (!$user->verifyPassword($password)) {
            $this->logger->warning("Invalid password", ['username' => $username]);
            return null;
        }

        $token = $this->generateToken($user);

        $this->logger->info("Login successful", [
            'username' => $username,
            'user_id' => $user->getId(),
        ]);

        return [
            'token' => $token,
            'user' => $user->toArray(),
            'expires_in' => $this->jwtExpiration,
        ];
    }

    /**
     * Register a new user
     */
    public function register(string $username, string $email, string $password): User
    {
        $this->logger->info("User registration", [
            'username' => $username,
            'email' => $email,
        ]);

        // Check if user already exists
        if ($this->userRepository->findByUsername($username) !== null) {
            throw new \RuntimeException("Username already exists");
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            throw new \RuntimeException("Email already exists");
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Create user
        $user = new User($username, $email, $passwordHash);
        $savedUser = $this->userRepository->save($user);

        $this->logger->info("User registered successfully", [
            'user_id' => $savedUser->getId(),
            'username' => $username,
        ]);

        return $savedUser;
    }

    /**
     * Generate JWT token for user
     */
    public function generateToken(User $user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + $this->jwtExpiration;

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
        ];

        return JWT::encode($payload, $this->jwtSecret, 'HS256');
    }

    /**
     * Validate and decode JWT token
     */
    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            return (array)$decoded;
        } catch (\Exception $e) {
            $this->logger->warning("Invalid token", ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get user from token
     */
    public function getUserFromToken(string $token): ?User
    {
        $payload = $this->validateToken($token);

        if ($payload === null || !isset($payload['user_id'])) {
            return null;
        }

        return $this->userRepository->findById((int)$payload['user_id']);
    }

    /**
     * Extract token from Authorization header
     */
    public static function extractTokenFromHeader(?string $authHeader): ?string
    {
        if ($authHeader === null || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
