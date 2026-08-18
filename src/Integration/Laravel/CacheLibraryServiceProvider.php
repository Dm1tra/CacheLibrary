<?php

declare(strict_types=1);

namespace CacheLibrary\Integration\Laravel;

use CacheLibrary\Adapters\LaravelAdapter;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel Service Provider для CacheLibrary
 * 
 * Регистрация в config/app.php:
 * ```php
 * 'providers' => [
 *     CacheLibrary\Integration\Laravel\CacheLibraryServiceProvider::class,
 * ],
 * ```
 * 
 * Использование в config/cache.php:
 * ```php
 * 'stores' => [
 *     'cachlibrary' => [
 *         'driver' => 'cachlibrary',
 *         'backend' => 'redis', // или 'file', 'memcached'
 *         'host' => '127.0.0.1',
 *         'port' => 6379,
 *         'prefix' => 'laravel_',
 *     ],
 * ],
 * ```
 */
class CacheLibraryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('cachlibrary', function ($app) {
            $config = $app['config']->get('cache.stores.cachlibrary', []);
            return LaravelAdapter::register($config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(CacheManager $cache): void
    {
        $cache->extend('cachlibrary', function ($app) {
            $config = $app['config']->get('cache.stores.cachlibrary', []);
            $adapter = LaravelAdapter::register($config);
            
            // Возвращаем совместимый с Laravel репозиторий
            return new \Illuminate\Cache\Repository(
                new class($adapter) implements \Illuminate\Contracts\Cache\Store {
                    private LaravelAdapter $adapter;
                    
                    public function __construct(LaravelAdapter $adapter)
                    {
                        $this->adapter = $adapter;
                    }
                    
                    public function get($key)
                    {
                        return $this->adapter->get($key);
                    }
                    
                    public function put($key, $value, $seconds): bool
                    {
                        return $this->adapter->put($key, $value, (int) $seconds);
                    }
                    
                    public function increment($key, $value = 1)
                    {
                        return $this->adapter->increment($key, $value);
                    }
                    
                    public function decrement($key, $value = 1)
                    {
                        return $this->adapter->decrement($key, $value);
                    }
                    
                    public function forever($key, $value): bool
                    {
                        return $this->adapter->put($key, $value, 0);
                    }
                    
                    public function forget($key): bool
                    {
                        return $this->adapter->forget($key);
                    }
                    
                    public function flush(): bool
                    {
                        return $this->adapter->flush();
                    }
                    
                    public function getPrefix(): string
                    {
                        return '';
                    }
                }
            );
        });
    }
}
