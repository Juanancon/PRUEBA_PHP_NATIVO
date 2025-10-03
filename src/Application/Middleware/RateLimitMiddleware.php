<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use App\Infrastructure\Database\Database;
use App\Domain\Service\LoggerInterface;
use PDO;

/**
 * Rate Limiting Middleware
 * Prevents API abuse by limiting requests per time window
 */
class RateLimitMiddleware
{
    private PDO $db;
    private LoggerInterface $logger;
    private bool $enabled;
    private int $maxRequests;
    private int $windowSeconds;

    public function __construct(
        Database $database,
        LoggerInterface $logger,
        ?bool $enabled = null,
        ?int $maxRequests = null,
        ?int $windowSeconds = null
    ) {
        $this->db = $database->getConnection();
        $this->logger = $logger;
        $this->enabled = $enabled ?? (getenv('RATE_LIMIT_ENABLED') === 'true');
        $this->maxRequests = $maxRequests ?? (int)(getenv('RATE_LIMIT_MAX_REQUESTS') ?: 100);
        $this->windowSeconds = $windowSeconds ?? (int)(getenv('RATE_LIMIT_WINDOW') ?: 3600);
    }

    /**
     * Check if request should be rate limited
     */
    public function check(?int $userId = null): bool
    {
        if (!$this->enabled) {
            return true;
        }

        $ipAddress = $this->getClientIp();
        $endpoint = $_SERVER['REQUEST_URI'] ?? '/';

        // Clean old entries
        $this->cleanOldEntries();

        // Get current request count
        $requestCount = $this->getRequestCount($ipAddress, $endpoint, $userId);

        if ($requestCount >= $this->maxRequests) {
            $this->logger->warning("Rate limit exceeded", [
                'ip' => $ipAddress,
                'endpoint' => $endpoint,
                'user_id' => $userId,
                'requests' => $requestCount,
            ]);
            return false;
        }

        // Increment request count
        $this->incrementRequestCount($ipAddress, $endpoint, $userId);

        return true;
    }

    /**
     * Require rate limit check or return 429 response
     */
    public function requireCheck(?int $userId = null): void
    {
        if (!$this->check($userId)) {
            http_response_code(429);
            header('Retry-After: ' . $this->windowSeconds);
            echo json_encode([
                'error' => 'Too Many Requests',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $this->windowSeconds,
            ]);
            exit;
        }
    }

    /**
     * Get request count for IP/endpoint combination
     */
    private function getRequestCount(string $ipAddress, string $endpoint, ?int $userId): int
    {
        $windowStart = date('Y-m-d H:i:s', time() - $this->windowSeconds);

        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(requests_count), 0) as total
             FROM api_rate_limits
             WHERE ip_address = :ip
             AND endpoint = :endpoint
             AND window_start >= :window_start'
        );

        $stmt->execute([
            'ip' => $ipAddress,
            'endpoint' => $endpoint,
            'window_start' => $windowStart,
        ]);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Increment request count
     */
    private function incrementRequestCount(string $ipAddress, string $endpoint, ?int $userId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO api_rate_limits (user_id, ip_address, endpoint, requests_count)
             VALUES (:user_id, :ip, :endpoint, 1)'
        );

        $stmt->execute([
            'user_id' => $userId,
            'ip' => $ipAddress,
            'endpoint' => $endpoint,
        ]);
    }

    /**
     * Clean old rate limit entries
     */
    private function cleanOldEntries(): void
    {
        $windowStart = date('Y-m-d H:i:s', time() - $this->windowSeconds);

        $stmt = $this->db->prepare(
            'DELETE FROM api_rate_limits WHERE window_start < :window_start'
        );

        $stmt->execute(['window_start' => $windowStart]);
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }

        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}
