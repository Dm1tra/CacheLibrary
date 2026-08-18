<?php

declare(strict_types=1);

namespace CacheLibrary\Adapters;

use CacheLibrary\Cache as BaseCache;

/**
 * OpenCart 4 Cache Adapter
 * 
 * Интегрирует CacheLibrary с OpenCart 4 через замену стандартного кеша.
 * Совместим с OpenCart 4.x API.
 */
class OpenCartAdapter
{
    private BaseCache $cache;
    private string $prefix = 'oc_';

    public function __construct(BaseCache $cache, string $prefix = 'oc_')
    {
        $this->cache = $cache;
        $this->prefix = $prefix;
    }

    /**
     * Получить значение из кеша (OpenCart API)
     */
    public function get(string $key): mixed
    {
        $value = $this->cache->get($this->normalizeKey($key));
        return $value === null ? null : $value;
    }

    /**
     * Сохранить значение в кеш (OpenCart API)
     * @param int $expire Время жизни в секундах (0 = без ограничения)
     */
    public function set(string $key, mixed $value, int $expire = 0): bool
    {
        $ttl = $expire > 0 ? $expire : null;
        return $this->cache->set($this->normalizeKey($key), $value, $ttl);
    }

    /**
     * Удалить значение из кеша (OpenCart API)
     */
    public function delete(string $key): bool
    {
        return $this->cache->delete($this->normalizeKey($key));
    }

    /**
     * Нормализовать ключ с префиксом
     */
    private function normalizeKey(string $key): string
    {
        // Удаляем существующий префикс если есть, чтобы избежать дублирования
        $key = ltrim($key, '/');
        return $this->prefix . $key;
    }

    /**
     * Создать адаптер для OpenCart 4
     * 
     * В system/startup.php замените:
     * ```php
     * $cache = new Cache('file');
     * ```
     * На:
     * ```php
     * $cache = OpenCartAdapter::create([
     *     'driver' => 'redis',
     *     'host' => '127.0.0.1',
     *     'port' => 6379,
     * ]);
     * ```
     */
    public static function create(array $config = []): self
    {
        $backend = match ($config['driver'] ?? 'file') {
            'redis' => new \CacheLibrary\Backend\RedisBackend($config),
            'memcached' => new \CacheLibrary\Backend\MemcachedBackend($config),
            default => new \CacheLibrary\Backend\FileBackend($config),
        };

        return new self(new BaseCache($backend), $config['prefix'] ?? 'oc_');
    }

    /**
     * Адаптер для использования как drop-in замена в OpenCart
     * 
     * Поместите этот файл в system/library/cache/cachlibrary.php
     */
    public static function register(): void
    {
        // Для OpenCart 4 можно использовать как replacement класс
        // См. документацию в README.md
    }
}

/**
 * Drop-in replacement класса Cache для OpenCart 4
 * 
 * Поместите этот код в system/library/cache.php или используйте
 * как замену стандартному классу Cache
 */
if (!class_exists('Cache', false)) {
    class Cache
    {
        private static ?BaseCache $instance = null;
        private string $prefix = 'oc_';

        public function __construct(string $adapter = 'file', array $config = [])
        {
            if (self::$instance === null) {
                $backend = match ($adapter) {
                    'redis' => new \CacheLibrary\Backend\RedisBackend($config),
                    'memcached' => new \CacheLibrary\Backend\MemcachedBackend($config),
                    default => new \CacheLibrary\Backend\FileBackend($config),
                };

                self::$instance = new BaseCache($backend);
            }
        }

        public function get(string $key): mixed
        {
            return self::$instance?->get($this->prefix . $key);
        }

        public function set(string $key, mixed $value, int $expire = 0): bool
        {
            $ttl = $expire > 0 ? $expire : null;
            return self::$instance?->set($this->prefix . $key, $value, $ttl) ?? false;
        }

        public function delete(string $key): bool
        {
            return self::$instance?->delete($this->prefix . $key) ?? false;
        }
    }
}
