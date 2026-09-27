<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Route\GateRouteDiscovery;

/**
 * Ensures runtime/OpenAPI parity can only use the Canon058 canonical source.
 */
final class Canon059OpenApiParityCanonicalSourceRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.059.openapi_parity_canonical_source';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        if (!$this->hasExternalApiRoute($context)) {
            return $this->result('skipped', 'No external runtime API routes were discovered.');
        }

        $openApiFiles = $this->openApiLookingFiles($context);
        if ([] === $openApiFiles) {
            return $this->result('skipped', 'No OpenAPI-looking artifacts were discovered.');
        }

        $canonical = $this->canonicalOpenApiSources($context);
        if ([] === $canonical) {
            return $this->result('failed', 'External API/OpenAPI parity must use a Canon058-compatible canonical source.', $openApiFiles);
        }

        if (count($canonical) > 1) {
            return $this->result('failed', 'Multiple Canon058-compatible OpenAPI sources exist; declare canonical_openapi_path.', $canonical);
        }

        return $this->result('passed', 'External API/OpenAPI parity has one Canon058-compatible canonical source: '.$canonical[0]);
    }

    private function hasExternalApiRoute(GateRuleContext $context): bool
    {
        foreach ((new GateRouteDiscovery())->discover($context->targetPath) as $route) {
            if (str_starts_with($route['path'], '/api/')) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function openApiLookingFiles(GateRuleContext $context): array
    {
        $paths = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($context->targetPath, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }

            $path = str_replace('\\', '/', $file->getPathname());
            if ($this->isIgnoredPath($path)) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            $basename = strtolower($file->getBasename());
            if (in_array($extension, ['yaml', 'yml', 'json'], true) && str_contains($basename, 'openapi')) {
                $paths[] = $this->relative($context, $file->getPathname());
            }
        }

        sort($paths);

        return $paths;
    }

    /** @return list<string> */
    private function canonicalOpenApiSources(GateRuleContext $context): array
    {
        $subjectPrefix = $this->subjectPrefix($context);
        if (null === $subjectPrefix) {
            return [];
        }

        foreach (['canonical_openapi_path', 'openapi_contract_path', 'openapi_path', 'api_openapi_path'] as $key) {
            $declared = $this->profileString($context, $key);
            if (null === $declared) {
                continue;
            }

            $declared = ltrim(str_replace('\\', '/', $declared), '/');

            return is_file($context->targetPath.DIRECTORY_SEPARATOR.$declared) && $this->isCanonicalOpenApiSource($declared, $subjectPrefix)
                ? [$declared]
                : [];
        }

        $openApiRoot = $context->targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openapi';
        if (!is_dir($openApiRoot)) {
            return [];
        }

        $candidates = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($openApiRoot, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }

            $relative = $this->relative($context, $file->getPathname());
            if ($this->isCanonicalOpenApiSource($relative, $subjectPrefix)) {
                $candidates[] = $relative;
            }
        }

        sort($candidates);

        return $candidates;
    }

    private function subjectPrefix(GateRuleContext $context): ?string
    {
        $composerPath = $context->targetPath.'/composer.json';
        if (!is_file($composerPath)) {
            return null;
        }

        $composer = json_decode((string) file_get_contents($composerPath), true);
        if (!is_array($composer) || !is_string($composer['name'] ?? null)) {
            return null;
        }

        $tokens = explode('/', strtolower($composer['name']));
        if (2 !== count($tokens) || '' === $tokens[1]) {
            return null;
        }

        return str_replace('-', '_', $tokens[1]).'_';
    }

    private function isCanonicalOpenApiSource(string $path, string $subjectPrefix): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $basename = strtolower(basename($normalized));
        $basename = str_ends_with($basename, '.yml') ? substr($basename, 0, -4).'.yaml' : $basename;

        return str_starts_with($normalized, 'config/openapi/') && str_starts_with($basename, $subjectPrefix) && str_ends_with($basename, '_openapi.yaml');
    }

    private function isIgnoredPath(string $path): bool
    {
        foreach (['/.git/', '/vendor/', '/node_modules/', '/.gating/', '/.idea/'] as $ignored) {
            if (str_contains($path, $ignored)) {
                return true;
            }
        }

        return false;
    }
}
