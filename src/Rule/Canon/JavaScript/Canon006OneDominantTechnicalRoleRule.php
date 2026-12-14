<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Checks explicit JavaScript module and top-level class role names against source location.
 */
final class Canon006OneDominantTechnicalRoleRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.006.javascript.dominant_technical_role';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $context->profile['component']['javascript_source_roots'] ?? null,
                ['js', 'jsx', 'mjs', 'cjs'],
                __DIR__.'/canon006_dominant_technical_role.cjs',
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'JavaScript role evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Explicit JavaScript module role order or source role directory conflicts.', [...$evidence['hard'], ...$evidence['semantic']]);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Compound or ambiguous JavaScript role names require architecture review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', 'No known dominant-role conflicts in selected JavaScript module and class names.');
    }
}
