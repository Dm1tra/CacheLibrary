<?php

declare(strict_types=1);

namespace CacheLibrary\Adapters;

use CacheLibrary\Cache as BaseCache;

/**
 * WordPress Cache Adapter
 * 
 * Интегрирует CacheLibrary с WordPress через WP Object Cache API.
 * Используйте как drop-in replacement для wp-content/object-cache.php
 */
class WordPressAdapter
{
    private static ?BaseCache $cache = null;
    private static string $groupPrefix = 'cachlibrary:';
    
    /**
     * Инициализация адаптера
     * Вызывается автоматически при подключении object-cache.php
     */
    public static function init(BaseCache $cache): void
    {
        self::$cache = $cache;
    }

    /**
     * Получить значение из кеша (WP API)
     */
    public static function wp_cache_get(string|int $key, string $group = '', bool $force = false): mixed
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        $value = self::$cache->get($fullKey);
        
        return $value === null ? false : $value;
    }

    /**
     * Сохранить значение в кеш (WP API)
     */
    public static function wp_cache_set(string|int $key, mixed $data, string $group = '', int $expire = 0): bool
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        $ttl = $expire > 0 ? $expire : null;
        
        return self::$cache->set($fullKey, $data, $ttl);
    }

    /**
     * Добавить значение, если ключ не существует (WP API)
     */
    public static function wp_cache_add(string|int $key, mixed $data, string $group = '', int $expire = 0): bool
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        
        if (self::$cache->has($fullKey)) {
            return false;
        }
        
        $ttl = $expire > 0 ? $expire : null;
        return self::$cache->set($fullKey, $data, $ttl);
    }

    /**
     * Удалить значение из кеша (WP API)
     */
    public static function wp_cache_delete(string|int $key, string $group = ''): bool
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        return self::$cache->delete($fullKey);
    }

    /**
     * Проверить существование ключа (WP API)
     */
    public static function wp_cache_has(string|int $key, string $group = ''): bool
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        return self::$cache->has($fullKey);
    }

    /**
     * Очистить весь кеш (WP API)
     */
    public static function wp_cache_flush(): bool
    {
        if (self::$cache === null) {
            return false;
        }
        
        return self::$cache->clear();
    }

    /**
     * Increment value (WP API)
     */
    public static function wp_cache_incr(string|int $key, int $n = 1, string $group = ''): int|false
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        $current = (int) self::$cache->get($fullKey);
        $new = $current + $n;
        
        return self::$cache->set($fullKey, $new) ? $new : false;
    }

    /**
     * Decrement value (WP API)
     */
    public static function wp_cache_decr(string|int $key, int $n = 1, string $group = ''): int|false
    {
        if (self::$cache === null) {
            return false;
        }
        
        $fullKey = self::buildKey($key, $group);
        $current = (int) self::$cache->get($fullKey);
        $new = $current - $n;
        
        return self::$cache->set($fullKey, $new) ? $new : false;
    }

    /**
     * Закрыть соединение (WP API)
     */
    public static function wp_cache_close(): bool
    {
        return true;
    }

    /**
     * Switch blog prefix (WP Multisite API)
     */
    public static function wp_cache_switch_to_blog(int $blog_id): void
    {
        self::$groupPrefix = 'cachlibrary:blog_' . $blog_id . ':';
    }

    /**
     * Построить полный ключ с префиксом группы
     */
    private static function buildKey(string|int $key, string $group): string
    {
        $prefix = self::$groupPrefix;
        
        if ($group !== '') {
            $prefix .= $group . ':';
        }
        
        return $prefix . (string) $key;
    }

    /**
     * Подключить адаптер как drop-in для WordPress
     * 
     * Скопируйте этот файл в wp-content/object-cache.php и добавьте:
     * 
     * ```php
     * require_once __DIR__ . '/../vendor/autoload.php';
     * 
     * $backend = new \CacheLibrary\Backend\RedisBackend([
     *     'host' => '127.0.0.1',
     *     'port' => 6379,
     * ]);
     * 
     * WordPressAdapter::init(new BaseCache($backend));
     * ```
     */
    public static function setup(array $config = []): void
    {
        $backend = match ($config['driver'] ?? 'file') {
            'redis' => new \CacheLibrary\Backend\RedisBackend($config),
            'memcached' => new \CacheLibrary\Backend\MemcachedBackend($config),
            default => new \CacheLibrary\Backend\FileBackend($config),
        };

        if ($config['multisite_prefix'] ?? false) {
            global $blog_id;
            self::$groupPrefix = 'cachlibrary:blog_' . ($blog_id ?? 1) . ':';
        }

        self::init(new BaseCache($backend));
    }
}
