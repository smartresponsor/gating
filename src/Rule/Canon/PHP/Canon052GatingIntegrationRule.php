<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Finder\Finder;

/**
 * Enforces installation and aggregate execution of Gating for canonical PHP consumers.
 */
final class Canon052GatingIntegrationRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.052.gating_integration';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $composerPath = $context->targetPath.'/composer.json';
        if (!is_file($composerPath)) {
            return $this->result('skipped', 'Target has no composer.json.');
        }

        $composer = json_decode((string) file_get_contents($composerPath), true);
        if (!is_array($composer)) {
            return $this->result('failed', 'composer.json is invalid.');
        }

        if ('gating/gate' === ($composer['name'] ?? null)) {
            return $this->checkOwner($context, $composer);
        }

        if (!$this->isCanonicalConsumer($composer)) {
            return $this->result('skipped', 'Target is not a canonical App\\ PHP consumer.');
        }

        $hits = [
            ...$this->dependencyHits($composer),
            ...$this->pathRepositoryHits($composer),
            ...$this->scriptHits($composer),
            ...$this->productionManifestHits($context),
            ...$this->artifactSurfaceHits($context),
        ];

        return [] === $hits
            ? $this->result('passed', 'Canonical consumer installs and executes Gating through the standard Composer contract.')
            : $this->result('failed', 'Canonical consumer Gating integration is incomplete or non-canonical.', array_values(array_unique($hits)));
    }

    /** @param array<string, mixed> $composer */
    private function isCanonicalConsumer(array $composer): bool
    {
        $psr4 = is_array($composer['autoload']['psr-4'] ?? null) ? $composer['autoload']['psr-4'] : [];

        return array_any(
            $psr4,
            fn ($path, $namespace): bool => is_string($namespace)
                && str_starts_with($namespace, 'App\\')
                && ('src/' === $path || 'src' === $path),
        );
    }

    /**
     * @param array<string, mixed> $composer
     *
     * @return list<string>
     */
    private function dependencyHits(array $composer): array
    {
        return 'dev-master' === ($composer['require-dev']['gating/gate'] ?? null)
            ? []
            : ['composer.json require-dev must pin gating/gate to dev-master.'];
    }

    /**
     * @param array<string, mixed> $composer
     *
     * @return list<string>
     */
    private function pathRepositoryHits(array $composer): array
    {
        $repository = $this->gatingPathRepository($composer['repositories'] ?? []);
        if (null === $repository) {
            return ['composer.json must expose ../Gating as a local path repository.'];
        }

        return true === ($repository['options']['symlink'] ?? null)
            ? []
            : ['../Gating path repository must declare options.symlink=true.'];
    }

    /** @return array<string, mixed>|null */
    private function gatingPathRepository(mixed $repositories): ?array
    {
        if (!is_array($repositories)) {
            return null;
        }

        foreach ($repositories as $repository) {
            if (!is_array($repository) || 'path' !== ($repository['type'] ?? null)) {
                continue;
            }
            if ('../gating' === strtolower(str_replace('\\', '/', (string) ($repository['url'] ?? '')))) {
                return $repository;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $composer
     *
     * @return list<string>
     */
    private function scriptHits(array $composer): array
    {
        $scripts = is_array($composer['scripts'] ?? null) ? $composer['scripts'] : [];
        $hits = [];

        if (!isset($scripts['gate']) || !str_contains($this->scriptText($scripts['gate']), 'gating')) {
            $hits[] = 'composer.json must expose a gate script that executes Gating.';
        }
        if (!isset($scripts['quality']) || !str_contains($this->scriptText($scripts['quality']), '@gate')) {
            $hits[] = 'composer.json quality script must include @gate.';
        }

        return $hits;
    }

    /** @return list<string> */
    private function productionManifestHits(GateRuleContext $context): array
    {
        $path = $context->targetPath.'/composer.prod.json';
        if (!is_file($path)) {
            return ['composer.prod.json must declare the packaged Gating dependency.'];
        }

        $production = json_decode((string) file_get_contents($path), true);
        if (!is_array($production)) {
            return ['composer.prod.json is invalid.'];
        }

        $hits = [];
        $requirements = array_merge(
            is_array($production['require'] ?? null) ? $production['require'] : [],
            is_array($production['require-dev'] ?? null) ? $production['require-dev'] : [],
        );
        if (!array_key_exists('gating/gate', $requirements)) {
            $hits[] = 'composer.prod.json must declare gating/gate without a filesystem path repository.';
        }
        if ($this->hasProductionGatingPathRepository($production['repositories'] ?? [])) {
            $hits[] = 'composer.prod.json must not resolve Gating through a local path repository.';
        }

        return $hits;
    }

    private function hasProductionGatingPathRepository(mixed $repositories): bool
    {
        if (!is_array($repositories)) {
            return false;
        }

        return array_any(
            $repositories,
            fn ($repository): bool => is_array($repository)
                && 'path' === ($repository['type'] ?? null)
                && str_contains(strtolower(str_replace('\\', '/', (string) ($repository['url'] ?? ''))), 'gating'),
        );
    }

    /** @return list<string> */
    private function artifactSurfaceHits(GateRuleContext $context): array
    {
        $artifactRoot = $context->targetPath.'/.gating';
        if (!is_dir($artifactRoot)) {
            return [];
        }

        $hits = [];
        $allowedTop = ['report', 'reports', 'evidence', 'cache', 'checksum', 'checksums', 'artifact', 'artifacts'];
        $finder = new Finder()->files()->in($artifactRoot);
        foreach ($finder as $file) {
            $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($artifactRoot))), '/');
            if ('README.md' === $relative) {
                continue;
            }

            $top = explode('/', $relative, 2)[0];
            if (!in_array($top, $allowedTop, true)) {
                $hits[] = '.gating/'.$relative.' is not generated artifact state; consumer .gating/ is artifact-only.';
            }
        }

        return $hits;
    }

    /** @param array<string, mixed> $composer */
    private function checkOwner(GateRuleContext $context, array $composer): GateRuleResult
    {
        $hits = [];
        if (!is_file($context->targetPath.'/bin/gating')) {
            $hits[] = 'Gating owner package must publish bin/gating.';
        }

        $scripts = is_array($composer['scripts'] ?? null) ? $composer['scripts'] : [];
        if (!isset($scripts['gate'])) {
            $hits[] = 'Gating owner package must expose a gate script.';
        }
        if (!isset($scripts['quality']) || !str_contains($this->scriptText($scripts['quality']), '@gate')) {
            $hits[] = 'Gating owner package quality script must include @gate.';
        }

        foreach (['.gating/bin', '.gating/src', '.gating/tool', '.gating/composer.json'] as $legacyRuntimePath) {
            if (file_exists($context->targetPath.'/'.$legacyRuntimePath)) {
                $hits[] = $legacyRuntimePath.' is a legacy duplicated package runtime; owner .gating is policy/tooling, while package runtime lives at the repository root.';
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Gating owner package publishes its CLI and self-verification Composer contract.')
            : $this->result('failed', 'Gating owner self-verification contract is incomplete.', $hits);
    }

    private function scriptText(mixed $script): string
    {
        if (is_string($script)) {
            return $script;
        }
        if (is_array($script)) {
            return implode("\n", array_filter($script, is_string(...)));
        }

        return '';
    }
}
