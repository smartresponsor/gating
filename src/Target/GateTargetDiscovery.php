<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Target;

/**
 * Provides the target discovery implementation used by the Gating runtime and rule execution flow.
 */
final readonly class GateTargetDiscovery
{
    /** @var list<string> */
    private const array IGNORED_NAMES = [
        '.git',
        'vendor',
        'node_modules',
        'var',
        'cache',
        'report',
        'evidence',
    ];

    /**
     * @return list<array{nameEntity:string,path:string,relative_path:string,has_composer:bool,has_src:bool,has_gating:bool,profile_candidate:?string}>
     */
    public function discover(string $rootPath, int $maxDepth = 2): array
    {
        $root = realpath($rootPath);
        if (false === $root || !is_dir($root)) {
            throw new \RuntimeException(sprintf('Discovery root was not found: %s', $rootPath));
        }

        $targets = [];
        $seen = [];
        foreach ($this->candidateDirectories($root, $maxDepth) as $directory) {
            $real = realpath($directory);
            if (false === $real || isset($seen[$real])) {
                continue;
            }

            $hasComposer = is_file($real.DIRECTORY_SEPARATOR.'composer.json');
            $hasSrc = is_dir($real.DIRECTORY_SEPARATOR.'src');
            $hasGating = is_dir($real.DIRECTORY_SEPARATOR.'.gating');
            if (!$hasComposer && !$hasSrc && !$hasGating) {
                continue;
            }

            $seen[$real] = true;
            $targets[] = [
                'nameEntity' => basename($real),
                'path' => $real,
                'relative_path' => $this->relativePath($root, $real),
                'has_composer' => $hasComposer,
                'has_src' => $hasSrc,
                'has_gating' => $hasGating,
                'profile_candidate' => $this->profileCandidate($real),
            ];
        }

        usort($targets, static fn (array $left, array $right): int => strcmp($left['relative_path'], $right['relative_path']));

        return $targets;
    }

    /** @return iterable<string> */
    private function candidateDirectories(string $root, int $maxDepth): iterable
    {
        yield $root;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isDir()) {
                continue;
            }

            $path = $file->getPathname();
            if ($this->isIgnored($path)) {
                continue;
            }

            $relative = $this->relativePath($root, $path);
            $depth = '.' === $relative ? 0 : substr_count($relative, '/') + 1;
            if ($depth > $maxDepth) {
                continue;
            }

            yield $path;
        }
    }

    /**
     * Determines whether ignored satisfies the current Gating condition.
     */
    private function isIgnored(string $path): bool
    {
        $segments = preg_split('#[\\\\/]#', $path) ?: [];

        return array_any($segments, fn ($segment) => in_array($segment, self::IGNORED_NAMES, true));
    }

    /**
     * Executes the relative path responsibility defined by this Gating component.
     */
    private function relativePath(string $root, string $path): string
    {
        $relative = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');

        return '' === $relative ? '.' : $relative;
    }

    /**
     * Executes the profile candidate responsibility defined by this Gating component.
     */
    private function profileCandidate(string $targetPath): ?string
    {
        $composerPath = $targetPath.DIRECTORY_SEPARATOR.'composer.json';
        if (is_file($composerPath)) {
            $composer = json_decode((string) file_get_contents($composerPath), true);
            if (is_array($composer) && 'gating/gate' === ($composer['name'] ?? null)) {
                $ownerProfile = $targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'gate_gating_profile.yaml';

                return is_file($ownerProfile) ? $ownerProfile : null;
            }
        }

        $matches = glob($targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'*_gating_profile.yaml') ?: [];
        sort($matches);

        return 1 === count($matches) ? $matches[0] : null;
    }
}
