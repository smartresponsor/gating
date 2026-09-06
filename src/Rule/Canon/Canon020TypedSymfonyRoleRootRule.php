<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon020TypedSymfonyRoleRootRule extends AbstractCanonRule
{
    private const array GENERIC_ROOTS = ['Common', 'Core', 'Support', 'Runtime', 'Infrastructure', 'Utility', 'Helper'];

    public function id(): string
    {
        return 'canon.020.typed_symfony_role_root';
    }

    public function check(RuleContext $context): RuleResult
    {
        $hits = [];
        foreach (self::GENERIC_ROOTS as $root) {
            if (is_dir($context->targetPath.'/src/'.$root)) {
                $hits[] = 'src/'.$root.'/ hides stable responsibilities behind a generic root.';
            }
        }

        return [] === $hits
            ? $this->result('passed', 'No known generic responsibility roots were found.')
            : $this->result('failed', 'Symfony/application types must live in explicit technical-role roots.', $hits);
    }
}
