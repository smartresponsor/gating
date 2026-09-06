<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon004SubjectFolderPlacementRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.004.subject_folder_placement';
    }

    public function check(RuleContext $context): RuleResult
    {
        $tokens = $this->profileList($context, 'subject_tokens');
        $prefix = $this->profileString($context, 'subject_prefix');
        if (null !== $prefix) {
            $tokens[] = $prefix;
        }
        $tokens = array_values(array_unique($tokens));
        if ([] === $tokens) {
            return $this->result('skipped', 'No subject_tokens or subject_prefix declared.');
        }
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $parts = explode('/', $this->relative($context, $file->getPathname()));
            foreach ($tokens as $token) {
                $position = array_search($token, $parts, true);
                if (false === $position || $position >= 3) {
                    continue;
                }
                if (2 === $position && 'Entity' === ($parts[1] ?? null)) {
                    continue;
                }
                $hits[] = implode('/', $parts).' uses '.$token.' before level 4.';
            }
        }

        return [] === $hits ? $this->result('passed', 'Subject folder placement is canonical.') : $this->result('failed', 'Premature subject folders found.', array_values(array_unique($hits)));
    }
}
