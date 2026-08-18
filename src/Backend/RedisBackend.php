<?php

declare(strict_types=1);

namespace CacheLibrary\Backend;

/**
 * Redis cache backend with key isolation and safe clear operation.
 */
class RedisBackend implements BackendInterface
{
    private \Redis $redis;
    private string $keyPrefix;
    private int $defaultTtl;

    /**
     * @param array<string, mixed> $config Configuration options:
     *   - host: string (default: '127.0.0.1')
     *   - port: int (default: 6379)
     *   - password: string|null (default: null)
     *   - database: int (default: 0)
     *   - timeout: float (default: 0.0)
     *   - prefix: string (default: 'cachelibrary:')
     *   - default_ttl: int (default: 3600)
     */
    public function __construct(array $config = [])
    {
        $this->keyPrefix = $config['prefix'] ?? 'cachelibrary:';
        $this->defaultTtl = (int) ($config['default_ttl'] ?? 3600);
        
        $this->redis = new \Redis();
        
        $host = $config['host'] ?? '127.0.0.1';
        $port = (int) ($config['port'] ?? 6379);
        $timeout = (float) ($config['timeout'] ?? 0.0);
        
        if (!$this->redis->connect($host, $port, $timeout)) {
            throw new \RuntimeException("Failed to connect to Redis at {$host}:{$port}");
        }
        
        if (isset($config['password']) && $config['password'] !== null) {
            if (!$this->redis->auth($config['password'])) {
                throw new \RuntimeException('Failed to authenticate with Redis');
            }
        }
        
        $database = (int) ($config['database'] ?? 0);
        if ($database !== 0 && !$this->redis->select($database)) {
            throw new \RuntimeException("Failed to select Redis database {$database}");
        }
    }

    /**
     * Generate prefixed key.
     */
    private function makeKey(string $key): string
    {
        return $this->keyPrefix . $key;
    }

    public function get(string $key): mixed
    {
        $value = $this->redis->get($this->makeKey($key));
        
        if ($value === false) {
            return null;
        }
        
        return unserialize($value, ['allowed_classes' => false]);
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $ttl = $ttl > 0 ? $ttl : $this->defaultTtl;
        $serialized = serialize($value);
        
        if ($ttl > 0) {
            return $this->redis->setex($this->makeKey($key), $ttl, $serialized);
        }
        
        return $this->redis->set($this->makeKey($key), $serialized);
    }

    public function delete(string $key): bool
    {
        $result = $this->redis->del($this->makeKey($key));
        return $result > 0;
    }

    public function has(string $key): bool
    {
        return $this->redis->exists($this->makeKey($key)) > 0;
    }

    public function clear(): bool
    {
        // Only delete keys with our prefix
        $keys = $this->redis->keys($this->keyPrefix . '*');
        
        if (empty($keys)) {
            return true;
        }
        
        // Use pipeline for efficiency
        $pipe = $this->redis->multi(\Redis::PIPELINE);
        foreach ($keys as $key) {
            $pipe->del($key);
        }
        
        return $pipe->exec() !== false;
    }
}
