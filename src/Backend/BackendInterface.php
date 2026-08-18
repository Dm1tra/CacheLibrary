<?php

declare(strict_types=1);

namespace CacheLibrary\Backend;

/**
 * Interface for cache backends.
 */
interface BackendInterface
{
    /**
     * Retrieve an item from the cache.
     *
     * @param string $key The cache key.
     * @return mixed The cached value, or null if not found or expired.
     */
    public function get(string $key): mixed;

    /**
     * Store an item in the cache.
     *
     * @param string $key The cache key.
     * @param mixed $value The value to cache.
     * @param int $ttl Time to live in seconds (0 means forever).
     * @return bool True on success, false on failure.
     */
    public function set(string $key, mixed $value, int $ttl = 0): bool;

    /**
     * Delete an item from the cache.
     *
     * @param string $key The cache key.
     * @return bool True if the item was deleted, false if it didn't exist.
     */
    public function delete(string $key): bool;

    /**
     * Check if an item exists in the cache.
     *
     * @param string $key The cache key.
     * @return bool True if the item exists and is not expired.
     */
    public function has(string $key): bool;

    /**
     * Clear all cache items belonging to this backend instance.
     *
     * @return bool True on success, false on failure.
     */
    public function clear(): bool;
}
