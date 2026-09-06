<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon011NoSilentFailureRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.011.no_silent_failure';
    }

    public function check(RuleContext $context): RuleResult
    {
        $hard = [];
        $semantic = [];
        foreach ($this->phpFiles($context) as $file) {
            $contents = (string) file_get_contents($file->getPathname());
            $relative = $this->relative($context, $file->getPathname());
            if (1 === preg_match('/catch\s*\([^)]*\)\s*\{\s*\}/s', $contents)) {
                $hard[] = $relative.' contains an empty catch block.';
            }
            if (1 === preg_match('/catch\s*\([^)]*\)\s*\{\s*return\s+(?:null|false|\[\])\s*;\s*\}/s', $contents)) {
                $semantic[] = $relative.' catches an exception and returns an empty success-like value.';
            }
        }

        if ([] !== $hard) {
            return $this->result('failed', 'Mandatory failures must not be silently swallowed.', $hard);
        }
        if ([] !== $semantic) {
            return $this->result('warning', 'Potential silent fallback requires contract review.', $semantic, 'warning');
        }

        return $this->result('passed', 'No known silent-failure patterns were detected.');
    }
}
