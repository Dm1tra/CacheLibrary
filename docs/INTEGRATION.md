# Интеграция CacheLibrary с фреймворками и CMS

CacheLibrary предоставляет адаптеры для популярных PHP-фреймворков и CMS, обеспечивая единую инфраструктуру кэширования с поддержкой различных backend'ов (File, Redis, Memcached).

## Поддерживаемые платформы

| Платформа | Адаптер | Статус |
|-----------|---------|--------|
| Laravel 9+ | `LaravelAdapter` | ✅ Готов |
| Yii Framework 3 | `Yii3Adapter` | ✅ Готов |
| WordPress | `WordPressAdapter` | ✅ Готов |
| OpenCart 4 | `OpenCartAdapter` | ✅ Готов |

---

## Laravel 9+

### Установка

```bash
composer require cachlibrary/cachlibrary
```

### Быстрая настройка

1. **Зарегистрируйте Service Provider** в `config/app.php`:

```php
'providers' => [
    // ...
    CacheLibrary\Integration\Laravel\CacheLibraryServiceProvider::class,
],
```

2. **Настройте store** в `config/cache.php`:

```php
'stores' => [
    'cachlibrary' => [
        'driver' => 'cachlibrary',
        'backend' => 'redis', // или 'file', 'memcached'
        'host' => '127.0.0.1',
        'port' => 6379,
        'database' => 0,
        'prefix' => 'laravel_',
    ],
],

'default' => env('CACHE_DRIVER', 'cachlibrary'),
```

### Использование

```php
use Illuminate\Support\Facades\Cache;

// Стандартный Laravel API
Cache::put('key', $value, 3600);
$value = Cache::get('key');
Cache::has('key');
Cache::forget('key');

// Через адаптер напрямую
$adapter = app('cachlibrary');
$adapter->get('key', 'default_value');
```

### Ручная регистрация (без Service Provider)

```php
use CacheLibrary\Adapters\LaravelAdapter;
use CacheLibrary\Backend\RedisBackend;
use CacheLibrary\Cache;

$backend = new RedisBackend([
    'host' => '127.0.0.1',
    'port' => 6379,
]);

$adapter = new LaravelAdapter(new Cache($backend));

// Регистрация как кастомного драйвера
Cache::extend('cachlibrary', fn() => $adapter);
```

---

## Yii Framework 3

### Установка

```bash
composer require cachlibrary/cachlibrary
```

### Настройка DI контейнера

В `config/common/params.php`:

```php
return [
    'yii.cache' => [
        '__class' => \CacheLibrary\Adapters\Yii3Adapter::class,
        '__construct()' => [
            new \CacheLibrary\Cache(
                new \CacheLibrary\Backend\RedisBackend([
                    'host' => '127.0.0.1',
                    'port' => 6379,
                ])
            ),
            'myapp' // префикс ключей
        ],
    ],
];
```

### Использование

```php
use Psr\SimpleCache\CacheInterface;

// Через DI контейнер
$cache = Yii::$container->get(CacheInterface::class);

// PSR-16 API
$cache->set('key', $value, 3600);
$value = $cache->get('key', 'default');
$cache->delete('key');
$cache->clear();

// Multiple operations
$cache->setMultiple(['key1' => 'val1', 'key2' => 'val2'], 3600);
$values = $cache->getMultiple(['key1', 'key2']);
```

---

## WordPress

### Установка

```bash
composer require cachlibrary/cachlibrary
```

### Drop-in Object Cache

1. **Создайте файл** `wp-content/object-cache.php`:

```php
<?php
/**
 * WordPress Object Cache с использованием CacheLibrary
 */

require_once __DIR__ . '/../vendor/autoload.php';

use CacheLibrary\Adapters\WordPressAdapter;
use CacheLibrary\Backend\RedisBackend;
use CacheLibrary\Cache;

$backend = new RedisBackend([
    'host' => '127.0.0.1',
    'port' => 6379,
    'database' => 0,
]);

WordPressAdapter::init(new Cache($backend));
```

2. **Для Multisite** добавьте префикс блога:

```php
WordPressAdapter::setup([
    'driver' => 'redis',
    'host' => '127.0.0.1',
    'port' => 6379,
    'multisite_prefix' => true,
]);
```

### Использование

```php
// Стандартный WordPress Object Cache API
wp_cache_set('my_key', $data, 'my_group', 3600);
$data = wp_cache_get('my_key', 'my_group');
wp_cache_delete('my_key', 'my_group');
wp_cache_has('my_key', 'my_group');

// Increment/Decrement
wp_cache_incr('counter', 1);
wp_cache_decr('counter', 1);

// Multisite
wp_cache_switch_to_blog($blog_id);
```

### Преимущества

- ✅ Совместимость со всеми плагинами
- ✅ Поддержка multisite
- ✅ Группировка ключей
- ✅ Автоматическая очистка при обновлении

---

## OpenCart 4

### Установка

```bash
composer require cachlibrary/cachlibrary
```

### Замена стандартного кеша

**Вариант 1:** Модификация `system/startup.php`

Замените:
```php
$cache = new Cache('file');
```

На:
```php
use CacheLibrary\Adapters\OpenCartAdapter;

$cache = OpenCartAdapter::create([
    'driver' => 'redis',
    'host' => '127.0.0.1',
    'port' => 6379,
    'prefix' => 'oc_',
]);
```

**Вариант 2:** Drop-in replacement

Скопируйте содержимое `OpenCartAdapter.php` в `system/library/cache.php` (сделайте backup оригинала).

### Использование

```php
// Стандартный OpenCart API
$this->cache->set('setting', $data, 3600);
$data = $this->cache->get('setting');
$this->cache->delete('setting');

// В контроллерах
$products = $this->cache->get('product.all');
if (!$products) {
    $products = $this->model_catalog_product->getProducts();
    $this->cache->set('product.all', $products, 3600);
}
```

---

## Конфигурация Backend'ов

### File Backend

```php
use CacheLibrary\Backend\FileBackend;

$backend = new FileBackend([
    'path' => '/var/cache/myapp',
    'prefix' => 'myapp_',
]);
```

### Redis Backend

```php
use CacheLibrary\Backend\RedisBackend;

$backend = new RedisBackend([
    'host' => '127.0.0.1',
    'port' => 6379,
    'database' => 0,
    'password' => null, // опционально
    'timeout' => 2.0,
    'persistent' => false,
    'prefix' => 'myapp_',
    'tls' => false, // включите для SSL/TLS
]);
```

### Memcached Backend

```php
use CacheLibrary\Backend\MemcachedBackend;

$backend = new MemcachedBackend([
    'servers' => [
        ['host' => '127.0.0.1', 'port' => 11211, 'weight' => 100],
        ['host' => '192.168.1.100', 'port' => 11211, 'weight' => 50],
    ],
    'prefix' => 'myapp_',
    'options' => [
        \Memcached::OPT_SERIALIZER => \Memcached::SERIALIZER_PHP,
        \Memcached::OPT_COMPRESSION => true,
    ],
]);
```

---

## Сравнение API

| Операция | Laravel | Yii3 (PSR-16) | WordPress | OpenCart |
|----------|---------|---------------|-----------|----------|
| Get | `Cache::get()` | `$cache->get()` | `wp_cache_get()` | `$cache->get()` |
| Set | `Cache::put()` | `$cache->set()` | `wp_cache_set()` | `$cache->set()` |
| Delete | `Cache::forget()` | `$cache->delete()` | `wp_cache_delete()` | `$cache->delete()` |
| Has | `Cache::has()` | `$cache->has()` | `wp_cache_has()` | - |
| Clear | `Cache::flush()` | `$cache->clear()` | `wp_cache_flush()` | - |
| Increment | `Cache::increment()` | - | `wp_cache_incr()` | - |

---

## Рекомендации по безопасности

1. **Изоляция ключей**: Все адаптеры используют префиксы для изоляции данных
2. **Очистка кеша**: `clear()` удаляет только ключи с префиксом библиотеки
3. **Атомарность**: Файловые операции атомарны (temp file + rename)
4. **Десериализация**: Запрещена десериализация объектов (`allowed_classes=false`)

---

## Troubleshooting

### Laravel: Driver not supported

Убедитесь, что Service Provider зарегистрирован в `config/app.php`.

### WordPress: Кеш не работает

Проверьте, что `object-cache.php` находится в `wp-content/` и autoload подключён.

### OpenCart: Ошибки после обновления

При обновлении OpenCart восстановите оригинальный `system/library/cache.php` и используйте Вариант 1 настройки.

### Redis: Connection refused

Проверьте, что Redis запущен и порт 6379 открыт:
```bash
redis-cli ping
# Должен вернуть PONG
```

---

## Дополнительные ресурсы

- [Документация по backend'ам](BACKENDS.md)
- [PSR-16 Specification](https://www.php-fig.org/psr/psr-16/)
- [Laravel Cache Documentation](https://laravel.com/docs/cache)
- [WordPress Object Cache](https://developer.wordpress.org/reference/functions/wp_cache_get/)
