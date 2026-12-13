<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Keeps the Failing mechanism consumer-agnostic.
 */
final class Canon064FailureContractOwnershipRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.064.failure_contract_ownership';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        if (!$this->isFailingOwner($context)) {
            return $this->result('skipped', 'Repository is not the failing/failure contract owner.');
        }

        $hits = [];
        $src = $context->targetPath.'/src';
        if (is_dir($src)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || 'php' !== strtolower($file->getExtension())) {
                    continue;
                }

                $contents = (string) file_get_contents($file->getPathname());
                if (1 === preg_match('/\\buse\\s+App\\\\(?!Failing\\\\)[A-Za-z0-9_\\\\]+;/', $contents, $match)) {
                    $hits[] = sprintf('%s imports consumer/application namespace: %s', $this->relative($context, $file->getPathname()), $match[0]);
                }
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Failing source has no reverse dependency on consumer application namespaces.')
            : $this->result('failed', 'Failing must not know consumer business implementations.', $hits);
    }

    private function isFailingOwner(GateRuleContext $context): bool
    {
        $composer = json_decode((string) @file_get_contents($context->targetPath.'/composer.json'), true);

        return is_array($composer) && 'failing/failure' === ($composer['name'] ?? null);
    }
}
