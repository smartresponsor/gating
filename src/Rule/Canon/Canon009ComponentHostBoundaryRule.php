<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon009ComponentHostBoundaryRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.009.component_host_boundary';
    }

    public function check(RuleContext $context): RuleResult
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
