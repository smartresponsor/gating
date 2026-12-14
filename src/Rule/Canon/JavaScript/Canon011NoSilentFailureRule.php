<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon011NoSilentFailureRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.011.javascript.no_silent_failure';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $context->profile['component']['javascript_source_roots'] ?? null,
                ['js', 'jsx', 'mjs', 'cjs'],
                __DIR__.'/canon011_no_silent_failure.cjs',
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'JavaScript Canon011 evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Mandatory failures must not be silently swallowed.', [...$evidence['hard'], ...$evidence['semantic']]);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Potential silent fallback requires contract review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', 'No known silent-failure patterns detected in selected source.');
    }
}
