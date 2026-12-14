<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Independently identifies reusable JavaScript type candidates under tooling roots.
 */
final class Canon015NoToolingArchitectureLeakRule extends GateAbstractCanonRule
{
    private const array TOOL_ROOTS = ['tool', 'tools', 'script', 'scripts'];

    public function id(): string
    {
        return 'canon.015.javascript.no_tooling_architecture_leak';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $roots = new GateSourcePathInventory()->existingRoots($context->targetPath, self::TOOL_ROOTS);
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $roots,
                ['js', 'jsx', 'mjs', 'cjs'],
                __DIR__.'/canon015_no_tooling_architecture_leak.cjs',
                allowEmpty: true,
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'JavaScript tooling evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'JavaScript tooling evidence contains a hard failure.', $evidence['hard']);
        }

        return [] === $evidence['semantic']
            ? $this->result('passed', 'No known reusable JavaScript type candidates under tooling roots.')
            : $this->result('warning', 'Reusable JavaScript types under tooling roots require architecture review.', $evidence['semantic'], 'warning');
    }
}
