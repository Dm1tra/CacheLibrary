<?php

declare(strict_types=1);

namespace CacheLibrary\Tests;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Backend\FileBackend;
use PHPUnit\Framework\TestCase;

/**
 * Contract tests for cache backends.
 */
abstract class BackendContractTestCase extends TestCase
{
    abstract protected function createBackend(): BackendInterface;
    abstract protected function clearBackend(BackendInterface $backend): void;

    private BackendInterface $backend;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backend = $this->createBackend();
    }

    protected function tearDown(): void
    {
        $this->clearBackend($this->backend);
        parent::tearDown();
    }

    public function testSetAndGet(): void
    {
        $this->assertTrue($this->backend->set('key1', 'value1'));
        $this->assertSame('value1', $this->backend->get('key1'));
    }

    public function testGetNonExistentKey(): void
    {
        $this->assertNull($this->backend->get('non_existent_key'));
    }

    public function testSetFalsyValues(): void
    {
        // Test false
        $this->assertTrue($this->backend->set('false_key', false));
        $this->assertFalse($this->backend->get('false_key'));
        $this->assertTrue($this->backend->has('false_key'));

        // Test 0
        $this->assertTrue($this->backend->set('zero_key', 0));
        $this->assertSame(0, $this->backend->get('zero_key'));
        $this->assertTrue($this->backend->has('zero_key'));

        // Test empty string
        $this->assertTrue($this->backend->set('empty_key', ''));
        $this->assertSame('', $this->backend->get('empty_key'));
        $this->assertTrue($this->backend->has('empty_key'));

        // Test empty array
        $this->assertTrue($this->backend->set('array_key', []));
        $this->assertSame([], $this->backend->get('array_key'));
        $this->assertTrue($this->backend->has('array_key'));

        // Test null
        $this->assertTrue($this->backend->set('null_key', null));
        $this->assertNull($this->backend->get('null_key'));
        $this->assertTrue($this->backend->has('null_key'));
    }

    public function testHas(): void
    {
        $this->assertFalse($this->backend->has('non_existent'));
        
        $this->backend->set('existing_key', 'value');
        $this->assertTrue($this->backend->has('existing_key'));
    }

    public function testDelete(): void
    {
        // Delete non-existent key
        $this->assertFalse($this->backend->delete('non_existent'));

        // Delete existing key
        $this->backend->set('to_delete', 'value');
        $this->assertTrue($this->backend->delete('to_delete'));
        $this->assertFalse($this->backend->has('to_delete'));
        $this->assertNull($this->backend->get('to_delete'));
    }

    public function testDeleteReturnsFalseForNonExistent(): void
    {
        $this->assertFalse($this->backend->delete('never_existed'));
    }

    public function testOverwrite(): void
    {
        $this->backend->set('overwrite_key', 'original');
        $this->assertSame('original', $this->backend->get('overwrite_key'));

        $this->backend->set('overwrite_key', 'updated');
        $this->assertSame('updated', $this->backend->get('overwrite_key'));
    }

    public function testClear(): void
    {
        $this->backend->set('clear_key1', 'value1');
        $this->backend->set('clear_key2', 'value2');
        
        $this->assertTrue($this->backend->clear());
        
        $this->assertNull($this->backend->get('clear_key1'));
        $this->assertNull($this->backend->get('clear_key2'));
        $this->assertFalse($this->backend->has('clear_key1'));
        $this->assertFalse($this->backend->has('clear_key2'));
    }

    public function testSetWithTtl(): void
    {
        $this->assertTrue($this->backend->set('ttl_key', 'value', 1));
        $this->assertSame('value', $this->backend->get('ttl_key'));
        $this->assertTrue($this->backend->has('ttl_key'));

        sleep(2);

        $this->assertNull($this->backend->get('ttl_key'));
        $this->assertFalse($this->backend->has('ttl_key'));
    }

    public function testComplexDataTypes(): void
    {
        $array = ['key' => 'value', 'nested' => [1, 2, 3]];
        $this->assertTrue($this->backend->set('array_key', $array));
        $this->assertSame($array, $this->backend->get('array_key'));

        $object = (object) ['prop' => 'value'];
        $this->assertTrue($this->backend->set('object_key', $object));
        $retrieved = $this->backend->get('object_key');
        $this->assertEquals($object, $retrieved);
    }
}
