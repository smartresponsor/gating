<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Requires canonical Symfony components to own a Composer-subject root Entity.
 */
final class Canon067RepositoryRootEntityRule extends GateAbstractCanonRule
{
    /** @var list<string> */
    private const array EXEMPT_PACKAGES = [
        'interfacing/interface',
        'viewing/view',
        'gating/gate',
    ];

    /** @var list<string> */
    private const array COMPONENT_BASELINE_PACKAGES = [
        'cruding/crud',
        'collectioning/collection',
        'tabling/table',
        'objecting/object',
        'viewing/view',
        'interfacing/interface',
    ];

    public function id(): string
    {
        return 'canon.067.repository_root_entity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $composerPath = $context->targetPath.'/composer.json';
        $composer = json_decode((string) @file_get_contents($composerPath), true);
        if (!is_array($composer)) {
            return $this->result('skipped', 'Composer package identity is unavailable; repository-root Entity applicability cannot be established.');
        }

        $packageName = $composer['name'] ?? null;
        if (!is_string($packageName) || 1 !== substr_count($packageName, '/')) {
            return $this->result('skipped', 'Composer package identity is not a canonical component package identity.');
        }

        if (in_array($packageName, self::EXEMPT_PACKAGES, true)) {
            return $this->result('passed', sprintf('%s is explicitly exempt from Entity and repository-root Entity requirements.', $packageName));
        }

        if (!$this->participatesInApplicationComposition($composer)) {
            return $this->result('skipped', 'Repository is not identified as a canonical Symfony application-composed component.');
        }

        [, $subjectToken] = explode('/', $packageName, 2);
        $subject = $this->studly($subjectToken);
        if ('' === $subject) {
            return $this->result('failed', 'Composer subject token cannot be converted to a root Entity identity.', [$packageName]);
        }

        $relativePath = sprintf('src/Entity/%s/%sEntity.php', $subject, $subject);
        $absolutePath = $context->targetPath.'/'.$relativePath;
        if (!is_file($absolutePath)) {
            return $this->result('failed', 'Canonical component is missing its repository root Entity.', [
                'package='.$packageName,
                'expected='.$relativePath,
            ]);
        }

        $contents = (string) file_get_contents($absolutePath);
        $declaration = $this->declaration($contents);
        if ($subject.'Entity' !== $declaration) {
            return $this->result('failed', 'Repository root Entity file does not declare the canonical root Entity class.', [
                'package='.$packageName,
                'expected='.$subject.'Entity',
                'declared='.($declaration ?? '<none>'),
                'path='.$relativePath,
            ]);
        }

        return $this->result('passed', sprintf('%s owns canonical repository root Entity %s.', $packageName, $relativePath));
    }

    /** @param array<string, mixed> $composer */
    private function participatesInApplicationComposition(array $composer): bool
    {
        if ('symfony-bundle' === ($composer['type'] ?? null)) {
            return true;
        }

        $require = $composer['require'] ?? [];
        if (is_array($require)) {
            foreach (self::COMPONENT_BASELINE_PACKAGES as $package) {
                if (array_key_exists($package, $require)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function studly(string $token): string
    {
        $parts = preg_split('/[^a-zA-Z0-9]+/', $token) ?: [];

        return implode('', array_map(static fn (string $part): string => ucfirst(strtolower($part)), array_filter($parts)));
    }
}
