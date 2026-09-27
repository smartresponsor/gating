<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;

/**
 * Ensures OpenAPI source contracts live under config/openapi with Canon038 subject-prefixed YAML filenames.
 */
final class Canon058CanonicalOpenApiSourceRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.058.canonical_openapi_source';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $prefix = $this->subjectPrefix($context);
        if (null === $prefix) {
            return $this->result('skipped', 'Target does not expose a usable Canon018 Composer subject identity.');
        }

        $declared = $this->declaredCanonicalPath($context);
        $paths = $this->openApiLookingFiles($context);
        if (null === $declared && [] === $paths) {
            return $this->result('skipped', 'No OpenAPI-looking artifacts were discovered.');
        }

        $violations = [];
        $warnings = [];
        $canonical = [];

        if (null !== $declared) {
            $this->validateCanonicalPath($context, $declared, $prefix, 'declared canonical source', $violations);
        }

        foreach ($paths as $path) {
            if ($this->isCanonicalSourcePath($path, $prefix)) {
                $canonical[] = $path;
                continue;
            }

            if (null !== $declared && $this->isGeneratedOrPublishedArtifact($path)) {
                $warnings[] = sprintf('%s is generated/published OpenAPI artifact; canonical source is %s', $path, $declared);
                continue;
            }

            $violations[] = sprintf('%s is not a canonical OpenAPI source; expected config/openapi/%s*_openapi.yaml', $path, $prefix);
        }

        if (null === $declared && count($canonical) > 1) {
            $violations[] = 'Multiple canonical OpenAPI candidates were discovered; declare canonical_openapi_path: '.implode(', ', $canonical);
        }

        if ([] !== $violations) {
            return $this->result('failed', 'Canonical OpenAPI source violations found.', array_values(array_unique($violations)));
        }

        if ([] !== $warnings) {
            return $this->result('warning', 'Canonical OpenAPI source is valid; generated/published OpenAPI artifacts were observed.', array_values(array_unique($warnings)), 'warning');
        }

        return $this->result('passed', sprintf('Canonical OpenAPI source is under config/openapi with %s subject prefix.', $prefix));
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

    private function declaredCanonicalPath(GateRuleContext $context): ?string
    {
        foreach (['canonical_openapi_path', 'openapi_contract_path', 'openapi_path', 'api_openapi_path'] as $key) {
            $declared = $this->profileString($context, $key);
            if (null !== $declared) {
                return $this->normalizeRelativePath($declared);
            }
        }

        return null;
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

    /** @param list<string> $violations */
    private function validateCanonicalPath(GateRuleContext $context, string $path, string $prefix, string $label, array &$violations): void
    {
        if (!is_file($context->targetPath.DIRECTORY_SEPARATOR.$path)) {
            $violations[] = sprintf('%s %s does not exist.', $label, $path);

            return;
        }

        if (!$this->isCanonicalSourcePath($path, $prefix)) {
            $violations[] = sprintf('%s %s must match config/openapi/%s*_openapi.yaml.', $label, $path, $prefix);
        }
    }

    private function isCanonicalSourcePath(string $path, string $prefix): bool
    {
        $normalized = $this->normalizeRelativePath($path);
        $basename = strtolower(basename($normalized));
        $basename = str_ends_with($basename, '.yml') ? substr($basename, 0, -4).'.yaml' : $basename;

        return str_starts_with($normalized, 'config/openapi/')
            && str_ends_with($basename, '_openapi.yaml')
            && str_starts_with($basename, $prefix);
    }

    private function isGeneratedOrPublishedArtifact(string $path): bool
    {
        $normalized = $this->normalizeRelativePath($path);
        foreach (['var/', 'public/', 'docs/', 'doc/', 'legacy/', 'api/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return true;
            }
        }

        return false;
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

    private function normalizeRelativePath(string $path): string
    {
        return ltrim(str_replace('\\', '/', $path), '/');
    }
}
