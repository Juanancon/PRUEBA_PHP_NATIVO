<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use App\Domain\Service\CacheInterface;

/**
 * File-based Cache Implementation
 * Simple caching using filesystem
 */
class FileCache implements CacheInterface
{
    private string $cachePath;
    private bool $enabled;

    public function __construct(?string $cachePath = null, ?bool $enabled = null)
    {
        $this->cachePath = $cachePath ?? __DIR__ . '/../../../cache';
        $this->enabled = $enabled ?? (getenv('CACHE_ENABLED') === 'true');

        // Create cache directory if it doesn't exist
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }
    }

    public function get(string $key)
    {
        if (!$this->enabled) {
            return null;
        }

        $filePath = $this->getFilePath($key);

        if (!file_exists($filePath)) {
            return null;
        }

        $data = file_get_contents($filePath);
        $cached = json_decode($data, true);

        if ($cached === null || !isset($cached['expires_at'])) {
            $this->delete($key);
            return null;
        }

        if ($cached['expires_at'] < time()) {
            $this->delete($key);
            return null;
        }

        return $cached['value'];
    }

    public function set(string $key, $value, int $ttl = 3600): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $filePath = $this->getFilePath($key);
        $data = [
            'value' => $value,
            'expires_at' => time() + $ttl,
        ];

        $json = json_encode($data);
        if ($json === false) {
            return false;
        }

        return file_put_contents($filePath, $json, LOCK_EX) !== false;
    }

    public function has(string $key): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $filePath = $this->getFilePath($key);

        if (!file_exists($filePath)) {
            return false;
        }

        $data = file_get_contents($filePath);
        $cached = json_decode($data, true);

        if ($cached === null || !isset($cached['expires_at'])) {
            $this->delete($key);
            return false;
        }

        if ($cached['expires_at'] < time()) {
            $this->delete($key);
            return false;
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $filePath = $this->getFilePath($key);

        if (file_exists($filePath)) {
            return unlink($filePath);
        }

        return false;
    }

    public function clear(): bool
    {
        $files = glob($this->cachePath . '/*.cache');

        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        return true;
    }

    /**
     * Get cache file path for a given key
     */
    private function getFilePath(string $key): string
    {
        $hash = md5($key);
        return $this->cachePath . '/' . $hash . '.cache';
    }

    /**
     * Clean expired cache files
     */
    public function cleanExpired(): int
    {
        $files = glob($this->cachePath . '/*.cache');
        $cleaned = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                $data = file_get_contents($file);
                $cached = json_decode($data, true);

                if ($cached && isset($cached['expires_at']) && $cached['expires_at'] < time()) {
                    unlink($file);
                    $cleaned++;
                }
            }
        }

        return $cleaned;
    }
}
