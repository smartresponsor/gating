<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\TypeScript\Canon011NoSilentFailureRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon011NoSilentFailureRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-011-typescript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/service', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testInertCatchFailsAndTargetIsNotExecuted(): void
    {
        $this->file("throw new Error('must not execute');\ntry { load(); } catch (error) { /* ignored */ ; }");
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertStringContainsString('load.ts:2 inert catch', implode(' | ', $result->evidence));
    }

    public function testFallbackCandidatesWarn(): void
    {
        $this->file('function f() { try { load(); } catch { return null; } } load().catch(() => {});');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testPropagationPassesWithoutExecutingTarget(): void
    {
        $this->file("throw new Error('never execute'); try { load(); } catch (e) { throw e; }");
        file_put_contents($this->root.'/src/service/foreign.py', 'try: pass');
        self::assertSame('passed', $this->check()->status);
    }

    public function testInvalidScopeAndParseFailureFailClosed(): void
    {
        $this->file('function broken( {');
        self::assertSame('failed', $this->check()->status);
        $this->file('function load() {}');
        foreach ([null, [], ['missing'], ['src', 'src/service']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentRegistrySelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.011.typescript.no_silent_failure']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon011NoSilentFailureRule::class, $rules[0]);
        self::assertNotContains('canon.011.typescript.no_silent_failure', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $source): void
    {
        file_put_contents($this->root.'/src/service/load.ts', $source);
    }

    private function check(mixed $roots = ['src/service']): GateRuleResult
    {
        return new Canon011NoSilentFailureRule()->check(new GateRuleContext($this->root, [
            'component' => ['typescript_source_roots' => $roots],
        ]));
    }
}
