<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Provides the canon009 component host boundary rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon009ComponentHostBoundaryRule extends GateAbstractCanonRule
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.009.component_host_boundary';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $hostNamespaces = $this->profileList($context, 'host_namespaces');
        if ([] === $hostNamespaces) {
            return $this->result('skipped', 'No host_namespaces declared in profile.');
        }
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $contents = (string) file_get_contents($file->getPathname());
            foreach ($hostNamespaces as $namespace) {
                if (str_contains($contents, $namespace.'\\')) {
                    $hits[] = $this->relative($context, $file->getPathname()).' references Host namespace '.$namespace;
                }
            }
        }

        return [] === $hits ? $this->result('passed', 'Standalone component has no Host implementation dependencies.') : $this->result('failed', 'Host implementation dependencies found in standalone component.', array_values(array_unique($hits)));
    }
}
