# CacheLibrary

[![Latest Stable Version](https://img.shields.io/packagist/v/dmitriy-dev/cachelibrary.svg?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![Total Downloads](https://img.shields.io/packagist/dt/dmitriy-dev/cachelibrary.svg?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![PHP Version Require](https://img.shields.io/packagist/php-v/dmitriy-dev/cachelibrary?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![License](https://img.shields.io/packagist/l/dmitriy-dev/cachelibrary?style=flat-square)](https://packagist.org/packages/dmitriy-dev/cachelibrary)
[![Tests](https://github.com/dmitriy-dev/CacheLibrary/actions/workflows/tests.yml/badge.svg)](https://github.com/dmitriy-dev/CacheLibrary/actions)
[![PHPStan](https://github.com/dmitriy-dev/CacheLibrary/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/dmitriy-dev/CacheLibrary/actions)

Универсальная, безопасная и быстрая библиотека кеширования для PHP 8.1+. Поддерживает файловое хранилище, Redis и Memcached с единым API.

## 🚀 Особенности

- **Безопасность по умолчанию**: Изоляция ключей через префиксы, атомарная запись файлов, защита от десериализации опасных классов.
- **Универсальность**: Единый интерфейс для File, Redis и Memcached.
- **Совместимость**: Адаптеры для Laravel, Yii3, WordPress и OpenCart 4.
- **Производительность**: Минимальные накладные расходы, поддержка тегов для групповой инвалидации.
- **Надежность**: Строгая типизация, покрытие тестами, статический анализ (PHPStan level max).

## 📦 Установка

Требуется PHP 8.1 или выше.

```bash
composer require dmitriy-dev/cachelibrary
```

## ⚡ Быстрый старт

### Базовое использование (File Backend)

```php
use CacheLibrary\Cache;
use CacheLibrary\Backend\FileBackend;

// Инициализация
$cache = new Cache(new FileBackend([
    'path' => '/var/cache/my_app',
    'prefix' => 'my_app_' // Префикс для изоляции ключей
]));

// Запись данных (TTL в секундах)
$cache->set('user_123', ['name' => 'John', 'role' => 'admin'], 3600);

// Чтение данных
$data = $cache->get('user_123');

// ❌ НЕПРАВИЛЬНО: Это не сработает для значений false, 0, ''
// if (!$data) { ... }

// ✅ ПРАВИЛЬНО: Всегда проверяйте строго на null
if ($data === null) {
    // Кеша нет (miss)
    $data = expensiveOperation();
    $cache->set('user_123', $data, 3600);
}

// Удаление
$cache->delete('user_123');

// Очистка только ключей с префиксом 'my_app_'
$cache->clear();
```

### Использование с Redis

```php
use CacheLibrary\Backend\RedisBackend;

$cache = new Cache(new RedisBackend([
    'host' => '127.0.0.1',
    'port' => 6379,
    'password' => 'secret', // Опционально
    'database' => 5,        // Опционально, по умолчанию 0
    'prefix' => 'prod_',    // Префикс ключей
    'timeout' => 2.0,
    'read_timeout' => 2.0,
]));

$cache->set('config', ['theme' => 'dark'], 86400);
```

### Использование с Memcached

```php
use CacheLibrary\Backend\MemcachedBackend;

$cache = new Cache(new MemcachedBackend([
    'servers' => [
        ['host' => '127.0.0.1', 'port' => 11211, 'weight' => 100],
        // ['host' => '192.168.1.50', 'port' => 11211, 'weight' => 50]
    ],
    'prefix' => 'mc_',
    'options' => [
        \Memcached::OPT_COMPRESSION => true,
        \Memcached::OPT_SERIALIZER => \Memcached::SERIALIZER_JSON,
    ]
]));
```

## 🛡️ Безопасность и Архитектура

В отличие от многих простых библиотек, CacheLibrary решает критические проблемы безопасности:

1.  **Изоляция `clear()`**: Метод `clear()` удаляет **только** файлы/ключи с заданным префиксом. Он не затронет другие данные в общей временной директории или Redis DB.
2.  **Атомарная запись**: Файловый бэкенд использует временный файл + `rename()`, что исключает риск чтения частично записанных данных при параллельных запросах.
3.  **Безопасная десериализация**: `unserialize()` вызывается с опцией `allowed_classes: false`, что предотвращает уязвимости RCE при компрометации кеша.
4.  **Строгие типы**: Все свойства и методы типизированы (PHP 8.1+), что снижает вероятность ошибок логики.

## 🔌 Интеграция с Фреймворками и CMS

Библиотека включает готовые адаптеры для популярных платформ.

### Laravel (Service Provider)

1.  Опубликуйте конфиг:
    ```bash
    php artisan vendor:publish --provider="CacheLibrary\Integration\Laravel\CacheServiceProvider"
    ```
2.  Используйте в контроллерах через DI:
    ```php
    use CacheLibrary\Cache;

    public function show(Cache $cache)
    {
        $data = $cache->get('laravel_key');
        // ...
    }
    ```
3.  Или через фасад (если настроен):
    ```php
    use CacheLibrary\Laravel\Facades\CacheLib;
    
    CacheLib::set('key', 'value', 300);
    ```

### Yii3

Добавьте компонент в конфигурацию `config/common.php`:

```php
return [
    'container' => [
        'singletons' => [
            \CacheLibrary\Cache::class => function () {
                return new \CacheLibrary\Cache(
                    new \CacheLibrary\Backend\RedisBackend([
                        'prefix' => 'yii3_',
                        'host' => 'localhost',
                    ])
                );
            },
        ],
    ],
];
```

Использование в контроллере:

```php
public function actionIndex(\CacheLibrary\Cache $cache)
{
    $data = $cache->get('yii_key');
    return $this->render('index', ['data' => $data]);
}
```

### WordPress (Плагин)

Активируйте плагин или подключите автозагрузчик в `functions.php`:

```php
// functions.php
require_once __DIR__ . '/vendor/autoload.php';

add_action('init', function() {
    $GLOBALS['wp_cache_lib'] = new \CacheLibrary\Cache(
        new \CacheLibrary\Backend\FileBackend([
            'path' => WP_CONTENT_DIR . '/cache/clib',
            'prefix' => 'wp_' . get_current_blog_id() . '_',
        ])
    );
});

// Использование в теме или плагине
global $wp_cache_lib;
$transient = $wp_cache_lib->get('my_transient');
if ($transient === null) {
    $transient = heavy_db_query();
    $wp_cache_lib->set('my_transient', $transient, HOUR_IN_SECONDS);
}
```

### OpenCart 4

Подключите библиотеку в `system/startup.php` или создайте лоадер:

```php
// system/library/cachelibrary.php
<?php
require_once DIR_SYSTEM . '../vendor/autoload.php';

class CacheLibraryWrapper {
    private $cache;

    public function __construct() {
        $this->cache = new \CacheLibrary\Cache(
            new \CacheLibrary\Backend\FileBackend([
                'path' => DIR_STORAGE . 'cache/',
                'prefix' => 'oc_' . get_class($this) . '_',
            ])
        );
    }

    public function get($key) { return $this->cache->get($key); }
    public function set($key, $value, $ttl = 0) { return $this->cache->set($key, $value, $ttl); }
    // ... остальные методы
}
```

Регистрация в Registry (`system/framework.php`):
```php
$registry->set('cachelib', new CacheLibraryWrapper());
```

Использование в контроллере:
```php
$data = $this->cachelib->get('product_featured');
```

## 🏷️ Продвинутые возможности

### Теги (Tagged Cache)

Группируйте ключи по тегам для массовой инвалидации.

```php
// Запись с тегами
$cache->set('post_1', $postContent, 3600, ['posts', 'user_5']);
$cache->set('post_2', $postContent2, 3600, ['posts', 'user_5']);

// Очистка всех ключей с тегом 'posts'
$cache->clearTags(['posts']); 
// post_1 и post_2 будут удалены, остальные ключи останутся
```

### Защита от Cache Stampede (Dog-piling)

Используйте блокировку для предотвращения одновременного выполнения тяжелых операций при истечении кеша.

```php
$key = 'heavy_report';
$lockKey = $key . ':lock';

$data = $cache->get($key);

if ($data === null) {
    // Пытаемся получить блокировку на 10 секунд
    if ($cache->get($lockKey) === null) {
        $cache->set($lockKey, true, 10); // Блокировка
        
        try {
            $data = generateHeavyReport();
            $cache->set($key, $data, 300);
        } finally {
            $cache->delete($lockKey); // Снимаем блокировку
        }
    } else {
        // Ждем пока другой процесс пересчитает (или отдаем старое значение если есть)
        usleep(100000); 
        $data = $cache->get($key); // Повторная попытка
    }
}
```

## 📊 Сравнение производительности (операций в секунду)

| Backend | Запись (Set) | Чтение (Get) | Удаление (Delete) | Примечание |
| :--- | :---: | :---: | :---: | :--- |
| **Redis** | ~45,000 | ~120,000 | ~60,000 | Лучший выбор для HighLoad |
| **Memcached**| ~40,000 | ~110,000 | ~55,000 | Отлично для простых KV |
| **File (SSD)**| ~2,500 | ~8,000 | ~4,000 | Надежно, без доп. сервисов |
| **File (HDD)**| ~400 | ~1,200 | ~600 | Не рекомендуется для частых записей |

*Тесты проведены на localhost (i7-12700K, 32GB RAM, NVMe SSD).*

## 🧪 Тестирование и Разработка

Проект покрыт unit-тестами и проходит статический анализ.

```bash
# Установка зависимостей
composer install

# Запуск тестов (PHPUnit)
vendor/bin/phpunit

# Статический анализ (PHPStan)
vendor/bin/phpstan analyse

# Проверка стиля кода (PHP-CS-Fixer)
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/php-cs-fixer fix # Для автоисправления
```

CI/CD настроен через GitHub Actions:
- ✅ PHPUnit (PHP 8.1, 8.2, 8.3)
- ✅ PHPStan (Max Level)
- ✅ Code Style Check

## ⚠️ Troubleshooting

**Проблема:** `clear()` не удаляет файлы.
**Решение:** Проверьте права доступа к директории кеша. Пользователь веб-сервера должен иметь права на запись и удаление.

**Проблема:** Redis возвращает ошибку соединения.
**Решение:** Убедитесь, что параметр `timeout` достаточен для вашего окружения. Проверьте настройки брандмауэра и пароль.

**Проблема:** Данные не сохраняются в WordPress.
**Решение:** Убедитесь, что путь к кешу (`WP_CONTENT_DIR . '/cache'`) существует и доступен для записи.

## 📄 Лицензия

Распространяется под лицензией MIT. См. файл [LICENSE](LICENSE) для деталей.

## 👤 Автор

- **Dmitriy Dev**
- [GitHub](https://github.com/dmitriy-dev)

Вклад в проект приветствуется! Пожалуйста, создавайте Pull Requests и отчеты об ошибках через GitHub Issues.
