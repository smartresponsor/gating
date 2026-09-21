<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Contract;

/**
 * Provides the rule context implementation used by the Gating runtime and rule execution flow.
 */
final readonly class GateRuleContext
{
    /** @param array<string, mixed> $profile */
    public function __construct(
        public string $targetPath,
        public array $profile = [],
    ) {
    }
}
