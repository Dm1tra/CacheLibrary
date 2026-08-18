# CacheLibrary

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dmitriy-dev/cachelibrary.svg?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![Total Downloads](https://img.shields.io/packagist/dt/dmitriy-dev/cachelibrary.svg?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![PHPStan Level](https://img.shields.io/badge/PHPStan-max%20level-brightgreen.svg?style=flat-square)](https://github.com/phpstan/phpstan)
[![PSR-12](https://img.shields.io/badge/code%20style-PSR--12-brightgreen.svg?style=flat-square)](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)
[![Tests](https://github.com/dmitriy-dev/CacheLibrary/actions/workflows/tests.yml/badge.svg)](https://github.com/dmitriy-dev/CacheLibrary/actions/workflows/tests.yml)
[![License](https://img.shields.io/packagist/l/dmitriy-dev/cachelibrary.svg?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)

Безопасная, универсальная библиотека кеширования с поддержкой File, Redis и Memcached backend'ов. Предоставляет единый API для различных платформ (Laravel, Yii3, WordPress, OpenCart) с гарантией атомарности операций и изоляции данных.

## Особенности

- ✅ **Безопасность**: Атомарная запись файлов, изоляция ключей по префиксу, безопасная десериализация
- ✅ **Универсальность**: Единый API для разных backend'ов и платформ
- ✅ **Надёжность**: Консистентное поведение при удалении несуществующих ключей
- ✅ **Совместимость**: Адаптеры для Laravel, Yii3, WordPress, OpenCart 4
- ✅ **Качество**: PHPUnit тесты, PHPStan max level, PSR-12 code style
- ✅ **Производительность**: Поддержка persistent connections, настраиваемые таймауты

## Требования

- PHP 8.1+
- Одно из следующих хранилищ:
  - Файловая система (требуется права на запись)
  - Redis (рекомендуется версия 5.0+)
  - Memcached (рекомендуется версия 1.5+)

## Установка

```bash
composer require dmitriy-dev/cachelibrary
```

## Быстрый старт

### Базовое использование

```php
use DmitriyDev\CacheLibrary\Cache;
use DmitriyDev\CacheLibrary\Backends\FileBackend;

$cache = new Cache(new FileBackend('/path/to/cache/dir'));

$cache->set('user_123', ['name' => 'John'], 3600);

$data = $cache->get('user_123');
if ($data !== null) {
    echo $data['name'];
}
```

### ⚠️ Важно: Корректная проверка cache miss

```php
// ❌ НЕПРАВИЛЬНО
if (!$data = $cache->get('key')) { }

// ✅ ПРАВИЛЬНО
$data = $cache->get('key');
if ($data === null) { }
```

## Backend'ы

### FileBackend

```php
use DmitriyDev\CacheLibrary\Backends\FileBackend;

$backend = new FileBackend(
    directory: '/var/cache/myapp',
    prefix: 'myapp_',
    permissions: 0755
);
```

### RedisBackend

```php
use DmitriyDev\CacheLibrary\Backends\RedisBackend;

$backend = new RedisBackend(
    host: '127.0.0.1',
    port: 6379,
    password: null,
    database: 0,
    prefix: 'myapp:',
    timeout: 2.5,
    persistent: true,
    tls: false
);
```

### MemcachedBackend

```php
use DmitriyDev\CacheLibrary\Backends\MemcachedBackend;

$backend = new MemcachedBackend(
    servers: [
        ['host' => '127.0.0.1', 'port' => 11211, 'weight' => 100],
    ],
    prefix: 'myapp:',
    timeout: 1000,
    persistent: true,
    compression: true
);
```

## Интеграция с фреймворками

### Laravel

#### Service Provider (`app/Providers/CacheLibraryProvider.php`)

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use DmitriyDev\CacheLibrary\Cache;
use DmitriyDev\CacheLibrary\Backends\RedisBackend;

class CacheLibraryProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('cachelibrary', function ($app) {
            $config = config('cachelibrary');
            
            $backend = match ($config['default']) {
                'redis' => new RedisBackend(
                    host: $config['redis']['host'],
                    port: $config['redis']['port'],
                    password: $config['redis']['password'],
                    database: $config['redis']['database'],
                    prefix: $config['redis']['prefix'],
                    timeout: $config['redis']['timeout']
                ),
                'file' => new \DmitriyDev\CacheLibrary\Backends\FileBackend(
                    directory: storage_path('framework/cache/cachelibrary'),
                    prefix: $config['file']['prefix']
                ),
            };
            
            return new Cache($backend);
        });
    }
}
```

#### Конфигурация (`config/cachelibrary.php`)

```php
<?php

return [
    'default' => env('CACHELIBRARY_DRIVER', 'redis'),
    
    'redis' => [
        'host' => env('CACHELIBRARY_REDIS_HOST', '127.0.0.1'),
        'port' => env('CACHELIBRARY_REDIS_PORT', 6379),
        'password' => env('CACHELIBRARY_REDIS_PASSWORD', null),
        'database' => env('CACHELIBRARY_REDIS_DATABASE', 0),
        'prefix' => env('CACHELIBRARY_REDIS_PREFIX', 'laravel_app:'),
        'timeout' => env('CACHELIBRARY_REDIS_TIMEOUT', 2.5),
    ],
    
    'file' => [
        'prefix' => env('CACHELIBRARY_FILE_PREFIX', 'laravel_app_'),
    ],
];
```

#### Использование

```php
use DmitriyDev\CacheLibrary\Cache;

class UserService
{
    public function __construct(private Cache $cache) {}
    
    public function getUser(int $id): ?array
    {
        $cacheKey = "user:{$id}";
        $user = $this->cache->get($cacheKey);
        
        if ($user === null) {
            $user = DB::table('users')->find($id);
            $this->cache->set($cacheKey, $user, 3600);
        }
        
        return $user;
    }
}
```

### Yii3

#### Конфигурация (`config/common.php`)

```php
<?php

use DmitriyDev\CacheLibrary\Cache;
use DmitriyDev\CacheLibrary\Backends\RedisBackend;

return [
    'cacheLibrary' => static function () {
        $backend = new RedisBackend(
            host: $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            port: (int)($_ENV['REDIS_PORT'] ?? 6379),
            prefix: 'yii3_app:',
            timeout: 2.5
        );
        
        return new Cache($backend);
    },
];
```

#### Контроллер

```php
final class UserController extends AbstractController
{
    public function __construct(private Cache $cache) {}
    
    public function show(int $id): ResponseInterface
    {
        $user = $this->cache->get("user:{$id}");
        
        if ($user === null) {
            $user = $this->userRepository->find($id);
            $this->cache->set("user:{$id}", $user, 3600);
        }
        
        return $this->render('user/show', ['user' => $user]);
    }
}
```

### WordPress

#### Плагин (`wp-content/plugins/cachelibrary-integration/cachelibrary-integration.php`)

```php
<?php
/**
 * Plugin Name: CacheLibrary Integration
 */

if (!defined('ABSPATH')) exit;

require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';

use DmitriyDev\CacheLibrary\Cache;
use DmitriyDev\CacheLibrary\Backends\RedisBackend;
use DmitriyDev\CacheLibrary\Backends\FileBackend;

class CacheLibrary_WP
{
    private static ?Cache $instance = null;
    
    public static function getInstance(): Cache
    {
        if (self::$instance === null) {
            $driver = defined('CACHELIBRARY_DRIVER') ? CACHELIBRARY_DRIVER : 'file';
            
            if ($driver === 'redis') {
                $backend = new RedisBackend(
                    host: defined('CACHELIBRARY_REDIS_HOST') ? CACHELIBRARY_REDIS_HOST : '127.0.0.1',
                    port: defined('CACHELIBRARY_REDIS_PORT') ? (int)CACHELIBRARY_REDIS_PORT : 6379,
                    prefix: defined('CACHELIBRARY_REDIS_PREFIX') ? CACHELIBRARY_REDIS_PREFIX : 'wp_' . get_current_blog_id() . ':',
                    timeout: defined('CACHELIBRARY_REDIS_TIMEOUT') ? (float)CACHELIBRARY_REDIS_TIMEOUT : 2.5
                );
            } else {
                $uploadDir = wp_upload_dir();
                $backend = new FileBackend(
                    directory: $uploadDir['basedir'] . '/cachelibrary',
                    prefix: 'wp_' . get_current_blog_id() . '_'
                );
            }
            
            self::$instance = new Cache($backend);
        }
        
        return self::$instance;
    }
}

function cachelibrary_get(string $key): mixed {
    return CacheLibrary_WP::getInstance()->get($key);
}

function cachelibrary_set(string $key, mixed $value, int $ttl = 3600): bool {
    return CacheLibrary_WP::getInstance()->set($key, $value, $ttl);
}
```

#### Использование в теме

```php
$data = cachelibrary_get('my_data');

if ($data === null) {
    $data = my_expensive_function();
    cachelibrary_set('my_data', $data, 3600);
}
```

### OpenCart 4

#### Библиотека (`system/library/cachelibrary.php`)

```php
<?php

use DmitriyDev\CacheLibrary\Cache;
use DmitriyDev\CacheLibrary\Backends\RedisBackend;
use DmitriyDev\CacheLibrary\Backends\FileBackend;

class CacheLibrary
{
    private static ?Cache $instance = null;
    
    public static function getInstance(): Cache
    {
        if (self::$instance === null) {
            $driver = defined('CACHELIBRARY_DRIVER') ? CACHELIBRARY_DRIVER : 'file';
            
            if ($driver === 'redis' && defined('CACHELIBRARY_REDIS_HOST')) {
                $backend = new RedisBackend(
                    host: CACHELIBRARY_REDIS_HOST,
                    port: defined('CACHELIBRARY_REDIS_PORT') ? (int)CACHELIBRARY_REDIS_PORT : 6379,
                    prefix: defined('CACHELIBRARY_REDIS_PREFIX') ? CACHELIBRARY_REDIS_PREFIX : 'oc:',
                    timeout: defined('CACHELIBRARY_REDIS_TIMEOUT') ? (float)CACHELIBRARY_REDIS_TIMEOUT : 2.5
                );
            } else {
                $backend = new FileBackend(
                    directory: DIR_CACHE . 'cachelibrary',
                    prefix: 'opencart_'
                );
            }
            
            self::$instance = new Cache($backend);
        }
        
        return self::$instance;
    }
    
    public static function get(string $key): mixed {
        return self::getInstance()->get($key);
    }
    
    public static function set(string $key, mixed $value, int $ttl = 3600): bool {
        return self::getInstance()->set($key, $value, $ttl);
    }
    
    public static function delete(string $key): bool {
        return self::getInstance()->delete($key);
    }
}
```

#### Модель

```php
class Product extends Model
{
    public function getPopularProducts(int $limit = 4): array
    {
        $cache_key = 'popular_products_' . $limit;
        $products = \CacheLibrary::get($cache_key);
        
        if ($products === null) {
            $query = $this->db->query("SELECT * FROM product WHERE status = 1 LIMIT {$limit}");
            $products = $query->rows;
            \CacheLibrary::set($cache_key, $products, 1800);
        }
        
        return $products ?: [];
    }
}
```

## Продвинутые паттерны

### Cache Stampede Protection

```php
public function getWithLock(string $key, callable $callback, int $ttl = 3600): mixed
{
    $data = $this->cache->get($key);
    
    if ($data !== null) {
        return $data;
    }
    
    $lockKey = "{$key}:lock";
    
    if ($this->cache->has($lockKey)) {
        usleep(100000);
        return $this->cache->get($key) ?? $callback();
    }
    
    $this->cache->set($lockKey, true, 10);
    
    try {
        $data = $callback();
        $this->cache->set($key, $data, $ttl);
        return $data;
    } finally {
        $this->cache->delete($lockKey);
    }
}
```

### Тегирование ключей

```php
class TaggedCache
{
    public function __construct(private Cache $cache) {}
    
    public function set(string $key, mixed $value, array $tags, int $ttl = 3600): bool
    {
        $this->cache->set($key, $value, $ttl);
        
        foreach ($tags as $tag) {
            $tagKey = "tag:{$tag}";
            $keys = $this->cache->get($tagKey) ?: [];
            $keys[] = $key;
            $this->cache->set($tagKey, array_unique($keys), 86400);
        }
        
        return true;
    }
    
    public function flushTags(array $tags): bool
    {
        foreach ($tags as $tag) {
            $keys = $this->cache->get("tag:{$tag}") ?: [];
            foreach ($keys as $key) {
                $this->cache->delete($key);
            }
            $this->cache->delete("tag:{$tag}");
        }
        return true;
    }
}
```

## Тестирование

```bash
composer install --dev
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
```

## Производительность

| Backend | Запись | Чтение | Clear |
|---------|--------|--------|-------|
| File | ~1ms | ~0.5ms | ~100ms* |
| Redis | ~0.5ms | ~0.3ms | ~10ms* |
| Memcached | ~0.3ms | ~0.2ms | ~5ms* |

*Зависит от количества ключей

## Лицензия

MIT License. См. файл [LICENSE](LICENSE).

## Контакты

- GitHub: [@dmitriy-dev](https://github.com/dmitriy-dev)
- Packagist: [dmitriy-dev/cachelibrary](https://packagist.org/packages/dmitriy-dev/cachelibrary)
