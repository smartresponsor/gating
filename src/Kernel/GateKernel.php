<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Kernel;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleInterface;
use App\Gating\Contract\GateRuleResult;

/**
 * Provides the gate kernel implementation used by the Gating runtime and rule execution flow.
 */
final readonly class GateKernel
{
    /** @param list<GateRuleInterface> $rules */
    public function __construct(private array $rules)
    {
    }

    /** @return list<GateRuleResult> */
    public function check(GateRuleContext $context): array
    {
        $results = [];
        foreach ($this->rules as $rule) {
            $results[] = $rule->check($context);
        }

        return $results;
    }
}
