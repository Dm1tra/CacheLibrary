<?php

declare(strict_types=1);

namespace CacheLibrary\Tests;

use CacheLibrary\Backend\BackendInterface;
use CacheLibrary\Backend\FileBackend;

/**
 * Tests for FileBackend.
 */
class FileBackendTest extends BackendContractTestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cachelibrary_test_' . uniqid();
        parent::setUp();
    }

    protected function createBackend(): BackendInterface
    {
        return new FileBackend($this->tempDir, 'test_');
    }

    protected function clearBackend(BackendInterface $backend): void
    {
        $backend->clear();
    }

    public function testCreatesDirectory(): void
    {
        $newDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cachelibrary_new_' . uniqid();
        
        try {
            $backend = new FileBackend($newDir, 'test_');
            $this->assertDirectoryExists($newDir);
        } finally {
            if (is_dir($newDir)) {
                array_map('unlink', glob($newDir . '/*'));
                rmdir($newDir);
            }
        }
    }

    public function testClearOnlyRemovesPrefixedFiles(): void
    {
        // Create a file that doesn't belong to our backend
        $otherFile = $this->tempDir . DIRECTORY_SEPARATOR . 'other_file.txt';
        file_put_contents($otherFile, 'other content');

        $this->backend->set('key1', 'value1');
        
        $this->assertTrue($this->backend->clear());
        
        // Other file should still exist
        $this->assertFileExists($otherFile);
        
        unlink($otherFile);
    }
}
