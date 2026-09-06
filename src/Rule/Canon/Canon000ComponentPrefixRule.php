<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon000ComponentPrefixRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.000.component_prefix';
    }

    public function check(RuleContext $context): RuleResult
    {
        $prefix = $this->profileString($context, 'subject_prefix');
        if (null === $prefix) {
            return $this->result('skipped', 'No subject_prefix is declared in profile.');
        }
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $contents = file_get_contents($file->getPathname());
            if (false === $contents || 1 !== preg_match('/\b(?:class|interface)\s+([A-Za-z_][A-Za-z0-9_]*)\b/', $contents, $m)) {
                continue;
            }
            if (!str_starts_with($m[1], $prefix)) {
                $hits[] = $this->relative($context, $file->getPathname()).' => '.$m[1];
            }
        }

        return [] === $hits ? $this->result('passed', 'Component subject prefix is canonical.') : $this->result('failed', 'Classes/interfaces must use subject prefix '.$prefix.'.', $hits);
    }
}
