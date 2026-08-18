<?php

declare(strict_types=1);

namespace CacheLibrary\Tests;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Backend\RedisBackend;

/**
 * Tests for RedisBackend.
 * 
 * @requires extension redis
 */
class RedisBackendTest extends BackendContractTestCase
{
    private array $config;

    protected function setUp(): void
    {
        $this->config = [
            'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('REDIS_PORT') ?: 6379),
            'database' => (int) (getenv('REDIS_DB') ?: 15), // Use DB 15 for tests
            'prefix' => 'cachelibrary_test:',
            'default_ttl' => 3600,
        ];
        
        parent::setUp();
    }

    protected function createBackend(): BackendInterface
    {
        return new RedisBackend($this->config);
    }

    protected function clearBackend(BackendInterface $backend): void
    {
        $backend->clear();
    }

    public function testAuthentication(): void
    {
        if (!getenv('REDIS_PASSWORD')) {
            $this->markTestSkipped('REDIS_PASSWORD not set');
        }

        $config = array_merge($this->config, [
            'password' => getenv('REDIS_PASSWORD'),
        ]);

        $backend = new RedisBackend($config);
        $this->assertTrue($backend->set('auth_test', 'value'));
        $this->assertSame('value', $backend->get('auth_test'));
    }

    public function testDatabaseSelection(): void
    {
        $config = array_merge($this->config, [
            'database' => 14,
            'prefix' => 'cachelibrary_test_db14:',
        ]);

        $backend = new RedisBackend($config);
        $this->assertTrue($backend->set('db_test', 'value'));
        $this->assertSame('value', $backend->get('db_test'));
    }
}
