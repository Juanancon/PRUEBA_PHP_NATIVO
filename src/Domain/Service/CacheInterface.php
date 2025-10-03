<?php

declare(strict_types=1);

namespace App\Domain\Service;

/**
 * Cache Interface
 * Allows for different caching implementations (File, Redis, Memcached)
 */
interface CacheInterface
{
    /**
     * Get a value from cache
     *
     * @return mixed|null
     */
    public function get(string $key);

    /**
     * Store a value in cache
     *
     * @param int $ttl Time to live in seconds
     */
    public function set(string $key, $value, int $ttl = 3600): bool;

    /**
     * Check if a key exists in cache
     */
    public function has(string $key): bool;

    /**
     * Delete a value from cache
     */
    public function delete(string $key): bool;

    /**
     * Clear all cache
     */
    public function clear(): bool;
}
