<?php

declare(strict_types=1);

namespace CacheLibrary\Backend;

/**
 * File-based cache backend with atomic operations and isolated key management.
 */
class FileBackend implements BackendInterface
{
    private string $directory;
    private string $keyPrefix;

    /**
     * @param string|null $directory Directory for cache files. Defaults to system temp dir.
     * @param string $keyPrefix Prefix for all cache keys to isolate them.
     */
    public function __construct(?string $directory = null, string $keyPrefix = 'cache_')
    {
        $this->keyPrefix = $keyPrefix;
        
        if ($directory === null) {
            $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cachelibrary';
        }
        
        $this->directory = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        
        if (!is_dir($this->directory)) {
            if (!mkdir($this->directory, 0755, true)) {
                throw new \RuntimeException("Failed to create cache directory: {$this->directory}");
            }
        }
    }

    /**
     * Generate a safe filename from a key.
     */
    private function getFilename(string $key): string
    {
        return $this->directory . $this->keyPrefix . md5($key) . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.cache';
    }

    public function get(string $key): mixed
    {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return null;
        }
        
        $content = @file_get_contents($filename);
        if ($content === false) {
            return null;
        }
        
        $data = @unserialize($content, ['allowed_classes' => false]);
        if (!is_array($data) || !isset($data['value'], $data['expires'])) {
            // Corrupted file, remove it
            @unlink($filename);
            return null;
        }
        
        if ($data['expires'] !== 0 && $data['expires'] < time()) {
            // Expired, remove it
            @unlink($filename);
            return null;
        }
        
        return $data['value'];
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $filename = $this->getFilename($key);
        
        $expires = $ttl > 0 ? time() + $ttl : 0;
        $data = [
            'value' => $value,
            'expires' => $expires,
        ];
        
        $serialized = serialize($data);
        
        // Atomic write: write to temp file then rename
        $tempFile = $filename . '.tmp.' . uniqid('', true);
        
        if (file_put_contents($tempFile, $serialized, LOCK_EX) === false) {
            return false;
        }
        
        if (!chmod($tempFile, 0644)) {
            @unlink($tempFile);
            return false;
        }
        
        if (!rename($tempFile, $filename)) {
            @unlink($tempFile);
            return false;
        }
        
        return true;
    }

    public function delete(string $key): bool
    {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return false;
        }
        
        return @unlink($filename);
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function clear(): bool
    {
        $files = glob($this->directory . $this->keyPrefix . '*.cache');
        
        if ($files === false) {
            return true;
        }
        
        $success = true;
        foreach ($files as $file) {
            if (!@unlink($file)) {
                $success = false;
            }
        }
        
        return $success;
    }
}
