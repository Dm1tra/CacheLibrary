<?php

declare(strict_types=1);

namespace CacheLibrary\Adapters;

use CacheLibrary\Cache as BaseCache;

/**
 * Yii3 Cache Adapter
 * 
 * Интегрирует CacheLibrary с Yii Framework 3 через yii\caching\CacheInterface.
 * Совместим с yii-di контейнером.
 */
class Yii3Adapter implements \Psr\SimpleCache\CacheInterface
{
    private BaseCache $cache;
    private string $prefix = '';

    public function __construct(BaseCache $cache, string $prefix = '')
    {
        $this->cache = $cache;
        $this->prefix = $prefix;
    }

    /**
     * Получить значение из кеша
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->cache->get($this->normalizeKey($key));
        return $value === null ? $default : $value;
    }

    /**
     * Сохранить значение в кеш
     */
    public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
    {
        $ttl = $this->normalizeTtl($ttl);
        return $this->cache->set($this->normalizeKey($key), $value, $ttl);
    }

    /**
     * Удалить значение из кеша
     */
    public function delete(string $key): bool
    {
        return $this->cache->delete($this->normalizeKey($key));
    }

    /**
     * Очистить весь кеш
     */
    public function clear(): bool
    {
        return $this->cache->clear();
    }

    /**
     * Получить несколько значений
     */
    public function getMultiple(iterable $keys, mixed $default = null): array
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get((string) $key, $default);
        }
        return $result;
    }

    /**
     * Сохранить несколько значений
     */
    public function setMultiple(iterable $values, int|\DateInterval|null $ttl = null): bool
    {
        $success = true;
        foreach ($values as $key => $value) {
            if (!$this->set((string) $key, $value, $ttl)) {
                $success = false;
            }
        }
        return $success;
    }

    /**
     * Удалить несколько значений
     */
    public function deleteMultiple(iterable $keys): bool
    {
        $success = true;
        foreach ($keys as $key) {
            if (!$this->delete((string) $key)) {
                $success = false;
            }
        }
        return $success;
    }

    /**
     * Проверить существование ключа
     */
    public function has(string $key): bool
    {
        return $this->cache->has($this->normalizeKey($key));
    }

    /**
     * Нормализовать ключ с префиксом
     */
    private function normalizeKey(string $key): string
    {
        return $this->prefix !== '' ? $this->prefix . ':' . $key : $key;
    }

    /**
     * Нормализовать TTL
     */
    private function normalizeTtl(int|\DateInterval|null $ttl): ?int
    {
        if ($ttl === null) {
            return null;
        }
        
        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            $end = $now->add($ttl);
            return (int) $end->format('U') - time();
        }
        
        return $ttl > 0 ? $ttl : null;
    }

    /**
     * Создать адаптер для Yii3 через DI контейнер
     * 
     * Конфигурация для config/common/params.php:
     * ```php
     * return [
     *     'yii.cache' => [
     *         '__class' => Yii3Adapter::class,
     *         '__construct()' => [
     *             new BaseCache(new FileBackend(['path' => '@runtime/cache']))
     *         ]
     *     ]
     * ];
     * ```
     */
    public static function create(array $config = []): self
    {
        $backend = match ($config['driver'] ?? 'file') {
            'redis' => new \CacheLibrary\Backend\RedisBackend($config),
            'memcached' => new \CacheLibrary\Backend\MemcachedBackend($config),
            default => new \CacheLibrary\Backend\FileBackend($config),
        };

        return new self(new BaseCache($backend), $config['prefix'] ?? '');
    }
}
