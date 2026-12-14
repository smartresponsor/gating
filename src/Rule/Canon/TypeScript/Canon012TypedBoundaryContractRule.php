<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon012TypedBoundaryContractRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.012.typescript.typed_boundary_contract';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $context->profile['component']['typescript_typed_boundary_internal_roots'] ?? null,
                ['ts', 'tsx', 'mts', 'cts'],
                __DIR__.'/canon012_typed_boundary_contract.cjs',
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'TypeScript Canon012 evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Internal typed-boundary evidence failed.', [...$evidence['hard'], ...$evidence['semantic']]);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Dynamic internal contracts require typed-boundary review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', 'No known broad explicit internal annotations detected.');
    }
}
