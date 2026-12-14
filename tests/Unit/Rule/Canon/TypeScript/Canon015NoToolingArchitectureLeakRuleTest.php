<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\TypeScript\Canon015NoToolingArchitectureLeakRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon015NoToolingArchitectureLeakRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon015-typescript-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testAbsentAndEmptyToolingRootsPass(): void
    {
        self::assertSame('passed', $this->check()->status);
        mkdir($this->root.'/tools');
        $this->file('scripts/readme.txt', 'not source');
        self::assertSame('passed', $this->check()->status);
    }

    public function testOneShotFunctionsAndProductionClassesPass(): void
    {
        $this->file('tool/migrate.ts', 'function migrate() { return 1; } migrate();');
        $this->file('src/Parser/invoice.ts', 'class InvoiceParser {}');
        $this->file('scripts/foreign.php', '<?php class InvoiceParser {}');
        self::assertSame('passed', $this->check()->status);
    }

    public function testAllToolingRootsAreInspected(): void
    {
        foreach (['tool', 'tools', 'script', 'scripts'] as $root) {
            $this->file($root.'/nested/invoice.ts', 'class InvoiceParser {}');
        }
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertSame('warning', $result->severity);
        self::assertCount(4, $result->evidence);
        self::assertStringContainsString('InvoiceParser', implode(' | ', $result->evidence));
    }

    public function testReusableDeclarationCandidates(): void
    {
        $this->file('tool/types.ts', 'class InvoiceParser {} const OrderResolver = class {}; interface Item {} enum State {Ready} type Contract = string;');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(5, $result->evidence);
    }

    public function testMalformedSelectedSourceFails(): void
    {
        $this->file('tools/invalid.ts', 'class {');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('error', $result->severity);
    }

    public function testMalformedRootFails(): void
    {
        $this->file('tools', 'not a directory');
        self::assertSame('failed', $this->check()->status);
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.015.typescript.no_tooling_architecture_leak']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon015NoToolingArchitectureLeakRule::class, $rules[0]);
        self::assertNotContains('canon.015.typescript.no_tooling_architecture_leak', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $path, string $content): void
    {
        $file = $this->root.'/'.$path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, $content);
    }

    private function check(): GateRuleResult
    {
        return new Canon015NoToolingArchitectureLeakRule()->check(new GateRuleContext($this->root));
    }
}
