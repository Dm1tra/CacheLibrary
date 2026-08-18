<?php

declare(strict_types=1);

namespace CacheLibrary\Tests;

use CacheLibrary\Cache;
use CacheLibrary\Backend\FileBackend;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the main Cache class.
 */
class CacheTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cachelibrary_test_' . uniqid();
    }

    public function testConstructWithStringBackend(): void
    {
        $cache = new Cache('file', ['directory' => $this->tempDir]);
        $this->assertInstanceOf(FileBackend::class, $cache->getBackend());
    }

    public function testConstructWithBackendInstance(): void
    {
        $backend = new FileBackend($this->tempDir);
        $cache = new Cache($backend);
        $this->assertSame($backend, $cache->getBackend());
    }

    public function testConstructWithInvalidBackend(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown backend: invalid');
        
        new Cache('invalid');
    }

    public function testDelegateMethodsToBackend(): void
    {
        $cache = new Cache('file', ['directory' => $this->tempDir]);

        // Test set
        $this->assertTrue($cache->set('key', 'value'));

        // Test get
        $this->assertSame('value', $cache->get('key'));

        // Test has
        $this->assertTrue($cache->has('key'));

        // Test delete
        $this->assertTrue($cache->delete('key'));
        $this->assertFalse($cache->has('key'));

        // Test clear
        $cache->set('key1', 'value1');
        $cache->set('key2', 'value2');
        $this->assertTrue($cache->clear());
        $this->assertFalse($cache->has('key1'));
        $this->assertFalse($cache->has('key2'));
    }
}
