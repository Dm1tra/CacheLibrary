# CacheLibrary

[![Latest Version](https://img.shields.io/packagist/v/dmitrakov/cachelibrary.svg)](https://packagist.org/packages/dmitrakov/cachelibrary)
[![PHP Version](https://img.shields.io/packagist/php-v/dmitrakov/cachelibrary.svg)](https://packagist.org/packages/dmitrakov/cachelibrary)
[![License](https://img.shields.io/packagist/l/dmitrakov/cachelibrary.svg)](https://packagist.org/packages/dmitrakov/cachelibrary)
[![Total Downloads](https://img.shields.io/packagist/dt/dmitrakov/cachelibrary.svg)](https://packagist.org/packages/dmitrakov/cachelibrary)

A lightweight PHP caching library with File, Redis, and Memcached backends.

## Features

- **Multiple backends**: File, Redis, and Memcached support
- **Unified API**: Consistent interface across all backends
- **Safe operations**: Atomic file writes, isolated key management
- **Type-safe**: PHP 8.1+ with strict types
- **PSR-4 autoloading**: Easy integration with modern projects

## Requirements

- PHP 8.1 or higher
- Optional: `ext-redis` for Redis backend
- Optional: `ext-memcached` for Memcached backend

## Installation

```bash
composer require dmitrakov/cachelibrary
```

## Usage

### Basic Example

```php
use CacheLibrary\Cache;

// Create cache instance with file backend (default)
$cache = new Cache('file');

// Set a value
$cache->set('user_123', ['name' => 'John', 'email' => 'john@example.com'], 3600);

// Get a value
$user = $cache->get('user_123');

// Check if key exists
if ($cache->has('user_123')) {
    echo 'User is cached';
}

// Delete a key
$cache->delete('user_123');

// Clear all cache
$cache->clear();
```

### Handling Cache Misses

**Important**: The `get()` method returns `null` on cache miss. To distinguish between a stored `null` value and a cache miss, use `has()`:

```php
$value = $cache->get('key');

if ($value === null) {
    // Could be a cache miss OR a stored null value
    if (!$cache->has('key')) {
        // Definitely a cache miss
        $value = computeExpensiveValue();
        $cache->set('key', $value);
    }
}

// For falsy values (false, 0, '', []), always use has():
$data = $cache->get('data');
if ($data === false && !$cache->has('data')) {
    // Cache miss - false was not actually stored
    $data = fetchData();
    $cache->set('data', $data);
}
```

### Backend Configuration

#### File Backend

```php
use CacheLibrary\Cache;

$cache = new Cache('file', [
    'directory' => '/path/to/cache',  // Defaults to system temp dir
    'prefix' => 'myapp_',             // Key prefix for isolation
]);
```

#### Redis Backend

```php
use CacheLibrary\Cache;

$cache = new Cache('redis', [
    'host' => '127.0.0.1',
    'port' => 6379,
    'password' => null,               // Optional authentication
    'database' => 0,                  // Redis database number
    'timeout' => 0.0,                 // Connection timeout
    'prefix' => 'myapp:',             // Key prefix for isolation
    'default_ttl' => 3600,            // Default TTL in seconds
]);
```

#### Memcached Backend

```php
use CacheLibrary\Cache;

$cache = new Cache('memcached', [
    'host' => '127.0.0.1',
    'port' => 11211,
    'persistent_id' => null,          // For persistent connections
    'prefix' => 'myapp:',             // Key prefix for isolation
    'default_ttl' => 3600,            // Default TTL in seconds
    'options' => [                    // Optional Memcached options
        \Memcached::OPT_COMPRESSION => true,
    ],
]);
```

### Custom Backend

You can implement your own backend by implementing `BackendInterface`:

```php
use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Cache;

class MyCustomBackend implements BackendInterface
{
    public function get(string $key): mixed { /* ... */ }
    public function set(string $key, mixed $value, int $ttl = 0): bool { /* ... */ }
    public function delete(string $key): bool { /* ... */ }
    public function has(string $key): bool { /* ... */ }
    public function clear(): bool { /* ... */ }
}

$cache = new Cache(new MyCustomBackend());
```

## API Reference

### Cache Class

| Method | Description | Returns |
|--------|-------------|---------|
| `get(string $key)` | Retrieve an item from cache | `mixed` (value or `null`) |
| `set(string $key, mixed $value, int $ttl = 0)` | Store an item | `bool` |
| `delete(string $key)` | Delete an item | `bool` (true if deleted) |
| `has(string $key)` | Check if item exists | `bool` |
| `clear()` | Clear all cached items | `bool` |
| `getBackend()` | Get the backend instance | `BackendInterface` |

### BackendInterface

All backends implement this interface:

```php
interface BackendInterface
{
    public function get(string $key): mixed;
    public function set(string $key, mixed $value, int $ttl = 0): bool;
    public function delete(string $key): bool;
    public function has(string $key): bool;
    public function clear(): bool;
}
```

## Behavior Notes

### Return Values

- `get()`: Returns the cached value or `null` if not found/expired
- `set()`: Returns `true` on success, `false` on failure
- `delete()`: Returns `true` if the key existed and was deleted, `false` otherwise
- `has()`: Returns `true` if the key exists and is not expired
- `clear()`: Returns `true` on success, `false` on failure

### TTL Handling

- `ttl = 0`: Uses backend default (File: forever, Redis/Memcached: configured default)
- `ttl > 0`: Item expires after specified seconds
- Negative TTL values are treated as 0

### Key Isolation

All backends use key prefixes to prevent conflicts:
- File: Files are stored in a dedicated subdirectory with prefixed names
- Redis/Memcached: Keys are prefixed with configurable prefix (default: `cachelibrary:`)

The `clear()` method only removes items belonging to this library instance.

## Development

### Running Tests

```bash
composer test
```

### Static Analysis

```bash
composer phpstan
```

### Code Style

```bash
composer cs-check   # Check code style
composer cs-fix     # Fix code style
```

### Run All Checks

```bash
composer check
```

## License

MIT License - see [LICENSE](LICENSE) file for details.