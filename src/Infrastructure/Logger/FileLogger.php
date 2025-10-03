<?php

declare(strict_types=1);

namespace App\Infrastructure\Logger;

use App\Domain\Service\LoggerInterface;

/**
 * File Logger Implementation
 * Logs to file system with different log levels
 */
class FileLogger implements LoggerInterface
{
    private string $logPath;
    private string $logLevel;
    private array $levels = [
        'debug' => 0,
        'info' => 1,
        'warning' => 2,
        'error' => 3,
        'critical' => 4,
    ];

    public function __construct(?string $logPath = null, ?string $logLevel = null)
    {
        $this->logPath = $logPath ?? (getenv('LOG_PATH') ?: __DIR__ . '/../../../logs');
        $this->logLevel = $logLevel ?? (getenv('LOG_LEVEL') ?: 'debug');

        // Create logs directory if it doesn't exist
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    /**
     * Write log entry to file
     */
    private function log(string $level, string $message, array $context = []): void
    {
        // Check if this log level should be logged
        if ($this->levels[$level] < $this->levels[$this->logLevel]) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextString = !empty($context) ? ' ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] [{$level}] {$message}{$contextString}" . PHP_EOL;

        $logFile = $this->logPath . '/app-' . date('Y-m-d') . '.log';

        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
