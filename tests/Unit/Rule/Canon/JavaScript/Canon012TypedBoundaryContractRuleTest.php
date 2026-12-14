<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\JavaScript\Canon012TypedBoundaryContractRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon012TypedBoundaryContractRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-012-javascript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/service', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testBroadExplicitContractsWarn(): void
    {
        $this->file('/** @param {*} data @returns {Object} */
function load(data) { return data; }');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testExplicitStructuredContractPassesAndNoOtherRuleRuns(): void
    {
        $this->file("/** @param {Invoice} data @returns {Invoice} */
function load(data) { return data; }\ntry { load(); } catch {}\nthrow new Error('never execute');");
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
        $rules = $registry->only(['canon.012.javascript.typed_boundary_contract']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon012TypedBoundaryContractRule::class, $rules[0]);
        self::assertNotContains('canon.012.javascript.typed_boundary_contract', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $source): void
    {
        file_put_contents($this->root.'/src/service/load.js', $source);
    }

    private function check(mixed $roots = ['src/service']): GateRuleResult
    {
        return new Canon012TypedBoundaryContractRule()->check(new GateRuleContext($this->root, [
            'component' => ['javascript_typed_boundary_internal_roots' => $roots],
        ]));
    }
}
