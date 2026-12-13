<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon048EntityDoesNotCrossAsyncBoundaryRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.048.entity_does_not_cross_async_boundary';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $entities = [];
        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (!str_starts_with($relative, 'src/Entity/')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            $namespace = $this->namespace($contents);
            $declaration = $this->declaration($contents);
            if (null !== $namespace && null !== $declaration) {
                $entities[] = $namespace.'\\'.$declaration;
            }
        }

        if ([] === $entities) {
            return $this->result('skipped', 'Target has no project Doctrine entity classes under src/Entity/.');
        }

        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (!str_starts_with($relative, 'src/Message/')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            foreach ($entities as $entity) {
                $quoted = preg_quote($entity, '/');
                if (1 !== preg_match('/(?:^use\s+'.$quoted.'(?:\s+as\s+\w+)?\s*;|\\\\'.$quoted.'\b)/mi', $contents)) {
                    continue;
                }

                $hits[] = sprintf('%s: async/message boundary directly references entity %s.', $relative, $entity);
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Project Doctrine entities do not cross Message boundaries.')
            : $this->result('failed', 'Doctrine entity dependency found in Message boundary.', array_values(array_unique($hits)));
    }
}
