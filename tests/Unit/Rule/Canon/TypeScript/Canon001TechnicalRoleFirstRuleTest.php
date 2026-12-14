<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\TypeScript\Canon001TechnicalRoleFirstRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon001TechnicalRoleFirstRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon001-typescript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testRoleFirstDirectoriesAndFlatModulesPass(): void
    {
        foreach (['service/billing/calculate.ts', 'Builder/invoice.ts', 'builderInvoice.ts', 'service-interface/load.ts', 'component/category/render.ts', 'index.ts', 'main.ts'] as $file) {
            $this->file($file);
        }
        self::assertSame('passed', $this->check()->status);
    }

    public function testSubjectFirstDirectoryAndModuleFail(): void
    {
        $this->file('billing/service/calculate.ts');
        $this->file('invoiceBuilder.ts');
        $this->file('billing/builderInvoice.ts');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertCount(3, $result->evidence);
    }

    public function testUnknownRolesWarnWithoutGuessing(): void
    {
        $this->file('custom/load.ts');
        $this->file('invoice.ts');
        $this->file('billing/service/load.php');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testInvalidScopeFails(): void
    {
        $this->file('service/load.ts');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['src/missing'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.001.typescript.technical_role_first']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon001TechnicalRoleFirstRule::class, $rules[0]);
        self::assertNotContains('canon.001.typescript.technical_role_first', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $path): void
    {
        $file = $this->root.'/src/app/'.$path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, 'intentionally not parsed');
    }

    private function check(mixed $roots = ['src/app']): GateRuleResult
    {
        return (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root, [
            'component' => ['typescript_source_roots' => $roots],
        ]));
    }
}
