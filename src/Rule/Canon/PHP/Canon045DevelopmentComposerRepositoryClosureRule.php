<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Requires root Composer path repositories to expose the reachable local first-party dependency closure.
 */
final class Canon045DevelopmentComposerRepositoryClosureRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.045.development_composer_repository_closure';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $rootComposer = $this->composer($context->targetPath.'/composer.json');
        if (null === $rootComposer) {
            return $this->result('skipped', 'Target has no valid composer.json.');
        }

        $rootPackage = is_string($rootComposer['name'] ?? null) ? $rootComposer['name'] : null;
        $rootRepositories = $this->localRepositories($context->targetPath, $rootComposer);
        if ([] === $rootRepositories) {
            return $this->result('skipped', 'Target declares no local sibling Composer repositories.');
        }

        $rootPackages = [];
        foreach ($rootRepositories as $repository) {
            if (null !== $repository['package']) {
                $rootPackages[$repository['package']] = true;
            }
        }

        $queue = $rootRepositories;
        $visited = [];
        $missing = [];

        while ([] !== $queue) {
            $repository = array_shift($queue);

            $path = $repository['path'];
            if (isset($visited[$path])) {
                continue;
            }
            $visited[$path] = true;

            $composer = $this->composer($path.'/composer.json');
            if (null === $composer) {
                continue;
            }

            $requires = is_array($composer['require'] ?? null) ? $composer['require'] : [];
            foreach ($this->localRepositories($path, $composer) as $transitive) {
                $package = $transitive['package'];
                if (null === $package || !array_key_exists($package, $requires)) {
                    continue;
                }

                if (null !== $rootPackage && $package === $rootPackage) {
                    continue;
                }

                if (!isset($rootPackages[$package])) {
                    $missing[$package] = sprintf('%s requires %s through local repository %s, but the root composer.json does not expose that repository.', $repository['package'] ?? $path, $package, $transitive['url']);
                }

                $queue[] = $transitive;
            }
        }

        return [] === $missing
            ? $this->result('passed', 'Root Composer repositories expose the reachable local first-party dependency closure.')
            : $this->result('failed', 'Root Composer repository closure is incomplete.', array_values($missing));
    }

    /** @return array<string, mixed>|null */
    private function composer(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $composer
     *
     * @return list<array{url:string,path:string,package:?string}>
     */
    private function localRepositories(string $ownerPath, array $composer): array
    {
        $repositories = [];
        foreach (($composer['repositories'] ?? []) as $repository) {
            if (!is_array($repository) || 'path' !== ($repository['type'] ?? null)) {
                continue;
            }

            $url = $repository['url'] ?? null;
            if (!is_string($url) || !str_starts_with(str_replace('\\', '/', $url), '../')) {
                continue;
            }

            $path = realpath($ownerPath.DIRECTORY_SEPARATOR.$url);
            if (false === $path) {
                continue;
            }

            $sibling = $this->composer($path.'/composer.json');
            $package = is_array($sibling) && is_string($sibling['name'] ?? null) ? $sibling['name'] : null;
            $repositories[] = ['url' => $url, 'path' => $path, 'package' => $package];
        }

        return $repositories;
    }
}
