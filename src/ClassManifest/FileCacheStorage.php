<?php

declare(strict_types=1);

namespace Cambis\Silverstan\ClassManifest;

use function dirname;
use function file_exists;
use function file_put_contents;
use function is_array;
use function is_dir;
use function mkdir;
use function rename;
use function tempnam;
use function unlink;
use function var_export;

final class FileCacheStorage
{
    public function __construct(
        private readonly string $cacheDir,
    ) {
    }

    /**
     * Load a cached class map and classes array from disk.
     *
     * @return array{classMapEntries: array<class-string, non-empty-string>, classes: array<lowercase-string, class-string>}|null
     */
    public function load(string $cacheKey): ?array
    {
        $path = $this->getCachePath($cacheKey);

        if (!file_exists($path)) {
            return null;
        }

        $data = @include $path;

        if (!is_array($data)) {
            return null;
        }

        if (!isset($data['classMapEntries'], $data['classes'])) {
            return null;
        }

        if (!is_array($data['classMapEntries']) || !is_array($data['classes'])) {
            return null;
        }

        return $data;
    }

    /**
     * Save the class map and classes array to disk.
     *
     * @param array<class-string, non-empty-string> $classMapEntries
     * @param array<lowercase-string, class-string> $classes
     */
    public function save(array $classMapEntries, array $classes, string $cacheKey): void
    {
        $path = $this->getCachePath($cacheKey);
        $dir = dirname($path);

        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $content = '<?php return ' . var_export([
            'classMapEntries' => $classMapEntries,
            'classes' => $classes,
        ], true) . ';';

        // Atomic write via temp file + rename
        $tmpFile = @tempnam($dir, 'silverstan_cache_');

        if ($tmpFile === false) {
            return;
        }

        if (@file_put_contents($tmpFile, $content) === false) {
            @unlink($tmpFile);
            return;
        }

        @rename($tmpFile, $path);
    }

    /**
     * @return non-empty-string
     */
    private function getCachePath(string $cacheKey): string
    {
        return $this->cacheDir . '/classmap-' . $cacheKey . '.php';
    }
}
