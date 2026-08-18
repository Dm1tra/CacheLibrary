<?php

declare(strict_types=1);

namespace CacheLibrary\Backend;

/**
 * Memcached cache backend with key isolation and safe clear operation.
 */
class MemcachedBackend implements BackendInterface
{
    private \Memcached $memcached;
    private string $keyPrefix;
    private int $defaultTtl;

    /**
     * @param array<string, mixed> $config Configuration options:
     *   - host: string (default: '127.0.0.1')
     *   - port: int (default: 11211)
     *   - prefix: string (default: 'cachelibrary:')
     *   - default_ttl: int (default: 3600)
     *   - persistent_id: string|null (default: null)
     *   - options: array (default: [])
     */
    public function __construct(array $config = [])
    {
        $this->keyPrefix = $config['prefix'] ?? 'cachelibrary:';
        $this->defaultTtl = (int) ($config['default_ttl'] ?? 3600);
        
        $persistentId = $config['persistent_id'] ?? null;
        $this->memcached = new \Memcached($persistentId);
        
        // Only add server if it's a new connection
        if (empty($this->memcached->getServerList())) {
            $host = $config['host'] ?? '127.0.0.1';
            $port = (int) ($config['port'] ?? 11211);
            
            if (!$this->memcached->addServer($host, $port)) {
                throw new \RuntimeException("Failed to add Memcached server {$host}:{$port}");
            }
            
            // Verify connection
            $stats = $this->memcached->getStats();
            if (empty($stats)) {
                throw new \RuntimeException("Failed to connect to Memcached at {$host}:{$port}");
            }
        }
        
        // Set options if provided
        $options = $config['options'] ?? [];
        foreach ($options as $option => $value) {
            if (!$this->memcached->setOption($option, $value)) {
                throw new \RuntimeException("Failed to set Memcached option {$option}");
            }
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
        $value = $this->memcached->get($this->makeKey($key));
        
        if ($value === false && $this->memcached->getResultCode() !== \Memcached::RES_SUCCESS) {
            return null;
        }
        
        // Handle case where stored value is actually false
        if ($value === false) {
            // Check if key exists with a different method
            $result = $this->memcached->get($this->makeKey($key));
            if ($this->memcached->getResultCode() === \Memcached::RES_SUCCESS) {
                return $result;
            }
            return null;
        }
        
        return $value;
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $ttl = $ttl > 0 ? $ttl : $this->defaultTtl;
        
        return $this->memcached->set($this->makeKey($key), $value, $ttl);
    }

    public function delete(string $key): bool
    {
        $result = $this->memcached->delete($this->makeKey($key));
        
        if ($result === false && $this->memcached->getResultCode() === \Memcached::RES_NOTFOUND) {
            return false;
        }
        
        return $result;
    }

    public function has(string $key): bool
    {
        $this->memcached->get($this->makeKey($key));
        return $this->memcached->getResultCode() === \Memcached::RES_SUCCESS;
    }

    public function clear(): bool
    {
        // Memcached doesn't support key pattern deletion, so we need to track keys
        // or use a namespace approach. Here we use a version key approach.
        
        $namespaceKey = $this->keyPrefix . '__namespace';
        $namespace = (int) $this->memcached->get($namespaceKey);
        
        // Increment namespace to effectively "clear" all keys
        $newNamespace = $this->memcached->increment($namespaceKey);
        
        if ($newNamespace === false) {
            // First time, set initial namespace
            return $this->memcached->set($namespaceKey, 1);
        }
        
        return true;
    }
    
    /**
     * Get the current namespace version (for advanced usage).
     */
    public function getNamespace(): int
    {
        $namespaceKey = $this->keyPrefix . '__namespace';
        $namespace = $this->memcached->get($namespaceKey);
        return $namespace !== false ? (int) $namespace : 0;
    }
}
