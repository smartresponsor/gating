<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\Python\Canon006OneDominantTechnicalRoleRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon006OneDominantTechnicalRoleRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon006-python-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testNativeModulesAndMatchingRolesPass(): void
    {
        $this->file('builder/builder_invoice.py');
        $this->file('builder/invoice.py');
        $this->file('service/billing/calculate.py');
        $this->file('service/category/operation.py');
        $this->file('repository.py');
        self::assertSame('passed', $this->check()->status);
    }

    public function testRoleAfterContextFailsEvenInsideMatchingDirectory(): void
    {
        $this->file('builder/invoice_builder.py');
        $this->file('invoiceBuilder.py');
        $this->file('service/service_invoice_builder.py');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertCount(3, $result->evidence);
        self::assertStringContainsString('role must come first', implode(' | ', $result->evidence));
    }

    public function testKnownRoleConflictFails(): void
    {
        $this->file('service/builder_invoice.py');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('canon.006.python.dominant_technical_role', $result->rule);
        self::assertStringContainsString('declares role builder under service/', implode(' | ', $result->evidence));
    }

    public function testCompoundAndUnrecognizedRolesWarn(): void
    {
        $this->file('service/builder_service_invoice.py');
        $this->file('custom/builder_invoice.py');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testInvalidScopeFailsAndForeignSourceIsIgnored(): void
    {
        $this->file('service/invoiceBuilder.php');
        $this->file('service/calculate.py');
        self::assertSame('passed', $this->check()->status);
        foreach ([null, [], ['src/missing'], ['src/app', 'src/app/service']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.006.python.dominant_technical_role']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon006OneDominantTechnicalRoleRule::class, $rules[0]);
        self::assertNotContains('canon.006.python.dominant_technical_role', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    public function testAstClassEvidenceAndInvalidSyntax(): void
    {
        $this->file('service/billing/invoice.py', "class InvoiceBuilder:\n    pass\n");
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertStringContainsString('invoice.py:1 declares role builder', implode(' | ', $result->evidence));
        $this->file('service/billing/invoice.py', "class InvoiceService:\n    pass\nraise RuntimeError('must not execute')\n");
        self::assertSame('passed', $this->check()->status);
        $this->file('service/billing/invoice.py', 'class :');
        self::assertSame('failed', $this->check()->status);
    }

    private function file(string $path, string $content = ''): void
    {
        $file = $this->root.'/src/app/'.$path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, $content);
    }

    private function check(mixed $roots = ['src/app']): GateRuleResult
    {
        return (new Canon006OneDominantTechnicalRoleRule())->check(new GateRuleContext($this->root, [
            'component' => ['python_source_roots' => $roots],
        ]));
    }
}
