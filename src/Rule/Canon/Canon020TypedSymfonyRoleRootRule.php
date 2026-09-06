<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

/**
 * Provides the canon020 typed symfony role root rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon020TypedSymfonyRoleRootRule extends AbstractCanonRule
{
    private const array GENERIC_ROOTS = ['Common', 'Core', 'Support', 'Runtime', 'Infrastructure', 'Utility', 'Helper'];

    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.020.typed_symfony_role_root';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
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
