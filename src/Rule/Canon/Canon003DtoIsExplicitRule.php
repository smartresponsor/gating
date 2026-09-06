<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon003DtoIsExplicitRule extends AbstractCanonRule
{
    public function id(): string
    {
        return 'canon.003.dto_explicit';
    }

    public function check(RuleContext $context): RuleResult
    {
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            $name = $file->getBasename('.php');
            $inDto = str_starts_with($relative, 'src/DTO/');
            if (str_starts_with($relative, 'src/Dto/')) {
                $hits[] = $relative.' uses Dto instead of DTO.';
            }
            if ($inDto && !str_ends_with($name, 'DTO')) {
                $hits[] = $relative.' lacks DTO suffix.';
            }
            if (str_ends_with($name, 'DTO') && !$inDto) {
                $hits[] = $relative.' must live under src/DTO/.';
            }
        }

        return [] === $hits ? $this->result('passed', 'DTO placement/casing/suffix are canonical.') : $this->result('failed', 'DTO convention violations found.', $hits);
    }
}
