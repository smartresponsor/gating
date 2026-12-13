<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Enforces canonical /api/vN placement for paths declared by the canonical OpenAPI source.
 */
final class Canon060OpenApiVersionPrefixRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.060.openapi_version_prefix';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $source = $this->canonicalOpenApiSource($context);
        if (null === $source) {
            return $this->result('skipped', 'No Canon058-compatible canonical OpenAPI source was discovered.');
        }

        try {
            $document = $this->readYaml($context->targetPath.DIRECTORY_SEPARATOR.$source);
        } catch (ParseException) {
            return $this->result(
                'failed',
                'Canonical OpenAPI source could not be parsed as YAML.',
                [$source],
            );
        }

        if (!is_array($document) || !is_array($document['paths'] ?? null)) {
            return $this->result('failed', 'Canonical OpenAPI source has no readable paths map.', [$source]);
        }

        $checked = 0;
        $violations = [];
        foreach ($document['paths'] as $path => $definition) {
            if (!is_string($path) || !$this->isApiPath($path)) {
                continue;
            }

            $segments = $this->segments($path);
            $versionIndexes = [];
            foreach ($segments as $index => $segment) {
                if ($this->isVersionLike($segment)) {
                    $versionIndexes[] = $index;
                }
            }

            if ([] === $versionIndexes) {
                continue;
            }

            ++$checked;
            foreach ($versionIndexes as $index) {
                $segment = $segments[$index];
                if (1 !== $index) {
                    $violations[] = sprintf('%s places API version token %s at segment %d; OpenAPI paths must use /api/vN/... [%s]', $path, $segment, $index + 1, $source);
                    continue;
                }

                if (1 !== preg_match('/^v[1-9][0-9]?$/', $segment)) {
                    $violations[] = sprintf('%s uses non-canonical API version token %s; expected v1 through v99 without leading zeroes [%s]', $path, $segment, $source);
                }
            }
        }

        if (0 === $checked) {
            return $this->result('skipped', 'No versioned OpenAPI API paths were discovered.');
        }

        return [] === $violations
            ? $this->result('passed', sprintf('OpenAPI versioned API paths use /api/vN prefix placement (%d path(s)).', $checked))
            : $this->result('failed', 'OpenAPI versioned API paths must place vN immediately after /api.', array_values(array_unique($violations)));
    }

    private function canonicalOpenApiSource(GateRuleContext $context): ?string
    {
        $subjectPrefix = $this->subjectPrefix($context);
        if (null === $subjectPrefix) {
            return null;
        }

        foreach (['canonical_openapi_path', 'openapi_contract_path', 'openapi_path', 'api_openapi_path'] as $key) {
            $declared = $this->profileString($context, $key);
            if (null === $declared) {
                continue;
            }

            $declared = ltrim(str_replace('\\', '/', $declared), '/');
            if (is_file($context->targetPath.DIRECTORY_SEPARATOR.$declared) && $this->isCanonicalOpenApiSource($declared, $subjectPrefix)) {
                return $declared;
            }

            return null;
        }

        $openApiRoot = $context->targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openapi';
        if (!is_dir($openApiRoot)) {
            return null;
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

        return 1 === count($candidates) ? $candidates[0] : null;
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

    /** @return array<string,mixed>|null */
    private function readYaml(string $path): ?array
    {
        $parsed = Yaml::parseFile($path);

        return is_array($parsed) ? $parsed : null;
    }

    private function isApiPath(string $path): bool
    {
        return str_starts_with($path, '/api/');
    }

    /** @return list<string> */
    private function segments(string $path): array
    {
        return array_values(array_filter(explode('/', trim($path, '/')), static fn (string $segment): bool => '' !== $segment));
    }

    private function isVersionLike(string $segment): bool
    {
        return 1 === preg_match('/^(?:v\d+|version\d+|\d+)$/i', $segment);
    }
}
