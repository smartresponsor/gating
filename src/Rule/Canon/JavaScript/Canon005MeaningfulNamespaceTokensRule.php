<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Independently identifies JavaScript ceremonial source-directory candidates.
 */
final class Canon005MeaningfulNamespaceTokensRule extends GateAbstractCanonRule
{
    private const array PATTERNS = ['/service/domain/application/data/', '/event/domain/', '/service/application/data/'];

    public function id(): string
    {
        return 'canon.005.javascript.meaningful_namespace_tokens';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $paths = new GateSourcePathInventory()->collect(
                $context->targetPath,
                $context->profile['component']['javascript_source_roots'] ?? null,
                ['js', 'jsx', 'mjs', 'cjs'],
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'JavaScript namespace evidence could not be established.', [$error->getMessage()]);
        }

        $hits = [];
        $candidates = [];
        foreach ($paths as $path) {
            $directories = array_map(strtolower(...), $path['directories']);
            $sequence = '/'.implode('/', $directories).'/';
            foreach (self::PATTERNS as $pattern) {
                if (str_contains($sequence, $pattern)) {
                    $hits[] = $path['path'].' matched ceremonial directory sequence '.$pattern;
                }
            }

            foreach ($directories as $index => $token) {
                if ($index > 0 && $token === $directories[$index - 1]) {
                    $candidates[] = $path['path'].' repeats adjacent directory token '.$token.'; review grouping.';
                }
            }
        }

        if ([] !== $hits) {
            return $this->result('failed', 'Known ceremonial namespace patterns require review.', [...$hits, ...$candidates], 'warning');
        }
        if ([] !== $candidates) {
            return $this->result('warning', 'Repeated directory tokens require architecture review.', $candidates, 'warning');
        }

        return $this->result('passed', 'No known ceremonial namespace patterns detected.', [], 'warning');
    }
}
