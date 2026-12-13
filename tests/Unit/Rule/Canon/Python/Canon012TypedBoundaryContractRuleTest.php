<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\Python\Canon012TypedBoundaryContractRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon012TypedBoundaryContractRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon012-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app/service', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testExplicitBroadSignaturesRequireReview(): void
    {
        $result = $this->scan(<<<'PYTHON'
from typing import Any as Dynamic, Mapping
class Service:
    async def _load(self, data: Dynamic) -> "Mapping[str, object]":
        return data
def convert(value: dict) -> list[Dynamic]:
    return []
PYTHON);
        self::assertSame('warning', $result->status);
        self::assertSame('warning', $result->severity);
        self::assertCount(4, $result->evidence);
        self::assertStringContainsString('Service._load parameter data', $result->evidence[0]);
    }

    public function testTypedContractsAndLocalFunctionsAreNotCandidates(): void
    {
        $result = $this->scan(<<<'PYTHON'
from typing import TypedDict, Any, Literal, Annotated
class Payload(TypedDict):
    name: str
def convert(value: Payload) -> list[str]:
    def local(data: Any) -> Any:
        return data
    return [value["name"]]
def literal(value: Literal["dict"]) -> Annotated[str, "object"]:
    return value
raise RuntimeError("never execute target")
PYTHON);
        self::assertSame('passed', $result->status);
    }

    public function testInvalidSyntaxFails(): void
    {
        self::assertSame('failed', $this->scan('def broken(:')->status);
    }

    public function testInvalidOrEmptyRootsFail(): void
    {
        foreach ([null, [], ['missing'], ['../outside'], ['src/app/service'], 'src/app/service'] as $roots) {
            self::assertSame('failed', $this->rule($roots)->status);
        }
    }

    public function testRuleDoesNotExecutePhpOrCanon011(): void
    {
        file_put_contents($this->root.'/src/app/service/example.php', '<?php function f(): mixed {}');
        $result = $this->scan("try:\n    operation()\nexcept Exception:\n    pass\ndef value() -> str:\n    return 'ok'\n");
        self::assertSame('passed', $result->status);
        self::assertSame('canon.012.python.typed_boundary_contract', $result->rule);
    }

    public function testIndependentSelectionAndLegacyIsolation(): void
    {
        $registry = new GateRuleRegistry();
        $selected = $registry->only(['canon.012.python.typed_boundary_contract']);
        self::assertCount(1, $selected);
        self::assertInstanceOf(Canon012TypedBoundaryContractRule::class, $selected[0]);
        self::assertNotContains('canon.012.python.typed_boundary_contract', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function scan(string $source): GateRuleResult
    {
        file_put_contents($this->root.'/src/app/service/example.py', $source);

        return $this->rule(['src/app/service']);
    }

    private function rule(mixed $roots): GateRuleResult
    {
        return (new Canon012TypedBoundaryContractRule())->check(new GateRuleContext($this->root, [
            'component' => ['python_typed_boundary_internal_roots' => $roots],
        ]));
    }
}
