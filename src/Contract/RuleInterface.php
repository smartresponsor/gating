<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Contract;

interface RuleInterface
{
    public function id(): string;

    public function check(RuleContext $context): RuleResult;
}
