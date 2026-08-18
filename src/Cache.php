<?php

declare(strict_types=1);

namespace CacheLibrary;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Backend\FileBackend;
use CacheLibrary\Backend\RedisBackend;
use CacheLibrary\Backend\MemcachedBackend;

/**
 * Main cache class providing a unified interface to different backends.
 */
class Cache
{
    private BackendInterface $backend;

    /**
     * @param BackendInterface|string $backend Backend instance or backend name ('file', 'redis', 'memcached')
     * @param array<string, mixed> $config Configuration for the backend (only used if $backend is a string)
     */
    public function __construct(BackendInterface|string $backend = 'file', array $config = [])
    {
        if (is_string($backend)) {
            $this->backend = $this->createBackend($backend, $config);
        } else {
            $this->backend = $backend;
        }
    }

    /**
     * Create a backend instance from a name.
     */
    private function createBackend(string $name, array $config): BackendInterface
    {
        return match ($name) {
            'file' => new FileBackend(
                $config['directory'] ?? null,
                $config['prefix'] ?? 'cache_'
            ),
            'redis' => new RedisBackend($config),
            'memcached' => new MemcachedBackend($config),
            default => throw new \InvalidArgumentException("Unknown backend: {$name}"),
        };
    }

    /**
     * Retrieve an item from the cache.
     *
     * @param string $key The cache key.
     * @return mixed The cached value, or null if not found or expired.
     */
    public function get(string $key): mixed
    {
        return $this->backend->get($key);
    }

    /**
     * Store an item in the cache.
     *
     * @param string $key The cache key.
     * @param mixed $value The value to cache.
     * @param int $ttl Time to live in seconds (0 means forever or backend default).
     * @return bool True on success, false on failure.
     */
    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        return $this->backend->set($key, $value, $ttl);
    }

    /**
     * Delete an item from the cache.
     *
     * @param string $key The cache key.
     * @return bool True if the item was deleted, false if it didn't exist.
     */
    public function delete(string $key): bool
    {
        return $this->backend->delete($key);
    }

    /**
     * Check if an item exists in the cache.
     *
     * @param string $key The cache key.
     * @return bool True if the item exists and is not expired.
     */
    public function has(string $key): bool
    {
        return $this->backend->has($key);
    }

    /**
     * Clear all cache items.
     *
     * @return bool True on success, false on failure.
     */
    public function clear(): bool
    {
        return $this->backend->clear();
    }

    /**
     * Get the underlying backend instance.
     */
    public function getBackend(): BackendInterface
    {
        return $this->backend;
    }
}
