<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\JavaScript\Canon001TechnicalRoleFirstRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon001TechnicalRoleFirstRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon001-javascript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testRoleFirstDirectoriesAndFlatModulesPass(): void
    {
        foreach (['service/billing/calculate.js', 'Builder/invoice.js', 'builderInvoice.js', 'service-interface/load.js', 'component/category/render.js', 'index.js', 'main.js'] as $file) {
            $this->file($file);
        }
        self::assertSame('passed', $this->check()->status);
    }

    public function testSubjectFirstDirectoryAndModuleFail(): void
    {
        $this->file('billing/service/calculate.js');
        $this->file('invoiceBuilder.js');
        $this->file('billing/builderInvoice.js');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertCount(3, $result->evidence);
    }

    public function testUnknownRolesWarnWithoutGuessing(): void
    {
        $this->file('custom/load.js');
        $this->file('invoice.js');
        $this->file('billing/service/load.php');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testInvalidScopeFails(): void
    {
        $this->file('service/load.js');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['src/missing'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.001.javascript.technical_role_first']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon001TechnicalRoleFirstRule::class, $rules[0]);
        self::assertNotContains('canon.001.javascript.technical_role_first', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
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
            'component' => ['javascript_source_roots' => $roots],
        ]));
    }
}
