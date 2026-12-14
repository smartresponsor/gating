<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Checks explicit TypeScript module and top-level class role names against source location.
 */
final class Canon006OneDominantTechnicalRoleRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.006.typescript.dominant_technical_role';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $context->profile['component']['typescript_source_roots'] ?? null,
                ['ts', 'tsx', 'mts', 'cts'],
                __DIR__.'/canon006_dominant_technical_role.cjs',
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'TypeScript role evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Explicit TypeScript module role order or source role directory conflicts.', [...$evidence['hard'], ...$evidence['semantic']]);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Compound or ambiguous TypeScript role names require architecture review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', 'No known dominant-role conflicts in selected TypeScript module and class names.');
    }
}
