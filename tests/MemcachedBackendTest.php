<?php

declare(strict_types=1);

namespace CacheLibrary\Tests;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Backend\MemcachedBackend;

/**
 * Tests for MemcachedBackend.
 * 
 * @requires extension memcached
 */
class MemcachedBackendTest extends BackendContractTestCase
{
    private array $config;

    protected function setUp(): void
    {
        $this->config = [
            'host' => getenv('MEMCACHED_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('MEMCACHED_PORT') ?: 11211),
            'prefix' => 'cachelibrary_test:',
            'default_ttl' => 3600,
        ];
        
        parent::setUp();
    }

    protected function createBackend(): BackendInterface
    {
        return new MemcachedBackend($this->config);
    }

    protected function clearBackend(BackendInterface $backend): void
    {
        $backend->clear();
    }

    public function testNamespaceClear(): void
    {
        $this->backend->set('key1', 'value1');
        $this->backend->set('key2', 'value2');
        
        $this->assertTrue($this->backend->clear());
        
        // After clear, keys should be inaccessible due to namespace increment
        $this->assertNull($this->backend->get('key1'));
        $this->assertNull($this->backend->get('key2'));
    }

    public function testPersistentConnection(): void
    {
        $persistentId = 'cachelibrary_persistent_test_' . uniqid();
        
        $config = array_merge($this->config, [
            'persistent_id' => $persistentId,
        ]);

        $backend1 = new MemcachedBackend($config);
        $backend1->set('persist_key', 'persist_value');

        // Create second instance with same persistent ID
        $backend2 = new MemcachedBackend($config);
        
        // Should be able to retrieve data set by first instance
        $this->assertSame('persist_value', $backend2->get('persist_key'));
    }
}
