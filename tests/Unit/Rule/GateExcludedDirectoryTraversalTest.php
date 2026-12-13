<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Mutation\GateMutationSafetyRule;
use App\Gating\Rule\Security\GateSecretLeakRule;
use App\Gating\Rule\Structure\GateForbiddenArchitectureRule;
use PHPUnit\Framework\TestCase;

final class GateExcludedDirectoryTraversalTest extends TestCase
{
    public function testDefaultExcludedDirectoryIsNotTraversedWhenUnreadable(): void
    {
        $root = sys_get_temp_dir().'/gating-excluded-traversal-'.bin2hex(random_bytes(4));
        $directory = $root.'/var/private';
        mkdir($directory, 0700, true);
        chmod($directory, 0000);
        try {
            $context = new GateRuleContext($root);
            foreach ([new GateForbiddenArchitectureRule(), new GateMutationSafetyRule(), new GateSecretLeakRule()] as $rule) {
                self::assertSame('passed', $rule->check($context)->status, $rule->id());
            }
        } finally {
            chmod($directory, 0700);
            rmdir($directory);
            rmdir($root.'/var');
            rmdir($root);
        }
    }
}
