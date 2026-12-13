<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Provides the canon005 meaningful namespace tokens rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon005MeaningfulNamespaceTokensRule extends GateAbstractCanonRule
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.005.meaningful_namespace_tokens';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $patterns = ['/Service/Domain/Application/Data/', '/Event/Domain/', '/Service/Application/Data/'];
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $relative = '/'.$this->relative($context, $file->getPathname());
            foreach ($patterns as $pattern) {
                if (str_contains($relative, $pattern)) {
                    $hits[] = ltrim($relative, '/').' matched '.$pattern;
                }
            }
        }

        return [] === $hits ? $this->result('passed', 'No known ceremonial namespace patterns detected.', [], 'warning') : $this->result('failed', 'Known ceremonial namespace patterns require review.', $hits, 'warning');
    }
}
