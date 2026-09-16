<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon046EntityDoesNotCrossAsyncBoundaryRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.046.entity_does_not_cross_async_boundary';
    }

    public function check(RuleContext $context): RuleResult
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
            if (!str_starts_with($relative, 'src/Message/') && !str_starts_with($relative, 'src/Command/')) {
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
            ? $this->result('passed', 'Project Doctrine entities do not cross Message/Command boundaries.')
            : $this->result('failed', 'Doctrine entity dependency found in Message/Command boundary.', array_values(array_unique($hits)));
    }
}
