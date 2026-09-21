<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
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

        $psr4 = is_array($composer['autoload']['psr-4'] ?? null) ? $composer['autoload']['psr-4'] : [];
        $canonicalConsumer = array_any($psr4, fn ($path, $namespace) => is_string($namespace) && str_starts_with($namespace, 'App\\') && ('src/' === $path || 'src' === $path));
        if (!$canonicalConsumer) {
            return $this->result('skipped', 'Target is not a canonical App\\ PHP consumer.');
        }

        $hits = [];
        if ('dev-master' !== ($composer['require-dev']['gating/gate'] ?? null)) {
            $hits[] = 'composer.json require-dev must pin gating/gate to dev-master.';
        }

        $gatingRepository = null;
        foreach (($composer['repositories'] ?? []) as $repository) {
            if (!is_array($repository) || 'path' !== ($repository['type'] ?? null)) {
                continue;
            }
            if ('../Gating' === str_replace('\\', '/', (string) ($repository['url'] ?? ''))) {
                $gatingRepository = $repository;
                break;
            }
        }
        if (null === $gatingRepository) {
            $hits[] = 'composer.json must expose ../Gating as a local path repository.';
        } elseif (true !== ($gatingRepository['options']['symlink'] ?? null)) {
            $hits[] = '../Gating path repository must declare options.symlink=true.';
        }

        $scripts = is_array($composer['scripts'] ?? null) ? $composer['scripts'] : [];
        if (!isset($scripts['gate']) || !str_contains($this->scriptText($scripts['gate']), 'gating')) {
            $hits[] = 'composer.json must expose a gate script that executes Gating.';
        }
        if (!isset($scripts['quality']) || !str_contains($this->scriptText($scripts['quality']), '@gate')) {
            $hits[] = 'composer.json quality script must include @gate.';
        }

        $productionPath = $context->targetPath.'/composer.prod.json';
        if (!is_file($productionPath)) {
            $hits[] = 'composer.prod.json must declare the packaged Gating dependency.';
        } else {
            $production = json_decode((string) file_get_contents($productionPath), true);
            if (!is_array($production)) {
                $hits[] = 'composer.prod.json is invalid.';
            } else {
                $productionRequirements = array_merge(
                    is_array($production['require'] ?? null) ? $production['require'] : [],
                    is_array($production['require-dev'] ?? null) ? $production['require-dev'] : [],
                );
                if (!array_key_exists('gating/gate', $productionRequirements)) {
                    $hits[] = 'composer.prod.json must declare gating/gate without a filesystem path repository.';
                }
                foreach (($production['repositories'] ?? []) as $repository) {
                    if (is_array($repository) && 'path' === ($repository['type'] ?? null) && str_contains(str_replace('\\', '/', (string) ($repository['url'] ?? '')), 'Gating')) {
                        $hits[] = 'composer.prod.json must not resolve Gating through a local path repository.';
                    }
                }
            }
        }

        $artifactRoot = $context->targetPath.'/.gating';
        if (is_dir($artifactRoot)) {
            $allowedTop = ['report', 'reports', 'evidence', 'cache', 'checksum', 'checksums', 'artifact', 'artifacts'];
            $finder = new Finder()->files()->in($artifactRoot);
            foreach ($finder as $file) {
                $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($artifactRoot))), '/');
                $top = explode('/', $relative, 2)[0];
                if ('README.md' === $relative) {
                    continue;
                }
                if (!in_array($top, $allowedTop, true)) {
                    $hits[] = '.gating/'.$relative.' is not generated artifact state; consumer .gating/ is artifact-only.';
                }
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Canonical consumer installs and executes Gating through the standard Composer contract.')
            : $this->result('failed', 'Canonical consumer Gating integration is incomplete or non-canonical.', array_values(array_unique($hits)));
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
