<?php

declare(strict_types=1);

namespace CacheLibrary\Adapters;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Cache as BaseCache;

/**
 * Laravel Cache Adapter
 * 
 * Интегрирует CacheLibrary с Laravel через кастомный Cache Store.
 * Поддерживает все возможности Laravel Cache API.
 */
class LaravelAdapter
{
    private BaseCache $cache;

    public function __construct(BaseCache $cache)
    {
        $this->cache = $cache;
    }

    /**
     * Получить значение из кеша
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->cache->get($key);
        return $value === null ? $default : $value;
    }

    /**
     * Сохранить значение в кеш
     */
    public function put(string $key, mixed $value, int $ttl = 0): bool
    {
        return $this->cache->set($key, $value, $ttl > 0 ? $ttl : null);
    }

    /**
     * Сохранить значение, если ключ не существует
     */
    public function add(string $key, mixed $value, int $ttl = 0): bool
    {
        return $this->cache->add($key, $value, $ttl > 0 ? $ttl : null);
    }

    /**
     * Удалить значение из кеша
     */
    public function forget(string $key): bool
    {
        return $this->cache->delete($key);
    }

    /**
     * Проверить существование ключа
     */
    public function has(string $key): bool
    {
        return $this->cache->has($key);
    }

    /**
     * Получить несколько значений
     */
    public function many(array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key);
        }
        return $result;
    }

    /**
     * Сохранить несколько значений
     */
    public function putMany(array $values, int $ttl = 0): bool
    {
        $success = true;
        foreach ($values as $key => $value) {
            if (!$this->put((string) $key, $value, $ttl)) {
                $success = false;
            }
        }
        return $success;
    }

    /**
     * Increment value
     */
    public function increment(string $key, int $value = 1): int|false
    {
        $current = (int) $this->get($key, 0);
        $new = $current + $value;
        return $this->put($key, $new) ? $new : false;
    }

    /**
     * Decrement value
     */
    public function decrement(string $key, int $value = 1): int|false
    {
        $current = (int) $this->get($key, 0);
        $new = $current - $value;
        return $this->put($key, $new) ? $new : false;
    }

    /**
     * Очистить весь кеш (только ключи с префиксом библиотеки)
     */
    public function flush(): bool
    {
        return $this->cache->clear();
    }

    /**
     * Get the underlying cache instance
     */
    public function getCache(): BaseCache
    {
        return $this->cache;
    }

    /**
     * Register with Laravel Cache Manager
     * 
     * Вызовите этот метод в сервис-провайдере:
     * Cache::extend('cachlibrary', fn($app) => new LaravelAdapter($baseCache));
     */
    public static function register(array $config): self
    {
        $backend = match ($config['driver'] ?? 'file') {
            'redis' => new \CacheLibrary\Backend\RedisBackend($config),
            'memcached' => new \CacheLibrary\Backend\MemcachedBackend($config),
            default => new \CacheLibrary\Backend\FileBackend($config),
        };

        return new self(new BaseCache($backend));
    }
}
