<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon062OpenApiProfileCanonicalPathAliasRule;
use PHPUnit\Framework\TestCase;

final class Canon062OpenApiProfileCanonicalPathAliasRuleTest extends TestCase
{
    public function testNoOpenApiPathDeclarationSkips(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir()));

        self::assertSame('skipped', $result->status);
    }

    public function testCanonicalKeyOnlyPasses(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir(), [
            'canonical_openapi_path' => 'config/openapi/billing_openapi.yaml',
        ]));

        self::assertSame('passed', $result->status);
    }

    public function testLegacyAliasOnlyWarns(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir(), [
            'openapi_path' => 'config/openapi/billing_openapi.yaml',
        ]));

        self::assertSame('warning', $result->status);
        self::assertStringContainsString('without canonical_openapi_path', $result->message);
    }

    public function testCanonicalAndLegacyAliasWithSamePathWarn(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir(), [
            'canonical_openapi_path' => 'config/openapi/billing_openapi.yaml',
            'openapi_path' => '/config\\openapi\\billing_openapi.yaml',
        ]));

        self::assertSame('warning', $result->status);
        self::assertStringContainsString('declarations agree', $result->message);
    }

    public function testConflictingOpenApiPathDeclarationsFail(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir(), [
            'canonical_openapi_path' => 'config/openapi/billing_openapi.yaml',
            'openapi_path' => 'public/openapi.json',
        ]));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('resolve to different paths', $result->message);
        self::assertStringContainsString('canonical_openapi_path=config/openapi/billing_openapi.yaml', implode(' | ', $result->evidence));
        self::assertStringContainsString('openapi_path=public/openapi.json', implode(' | ', $result->evidence));
    }

    public function testMultipleLegacyAliasesWithSamePathWarn(): void
    {
        $result = (new Canon062OpenApiProfileCanonicalPathAliasRule())->check(new GateRuleContext(sys_get_temp_dir(), [
            'openapi_contract_path' => 'config/openapi/billing_openapi.yaml',
            'api_openapi_path' => 'config/openapi/billing_openapi.yaml',
        ]));

        self::assertSame('warning', $result->status);
    }
}
