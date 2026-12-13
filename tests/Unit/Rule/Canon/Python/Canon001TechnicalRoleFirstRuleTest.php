<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\Python\Canon001TechnicalRoleFirstRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon001TechnicalRoleFirstRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon001-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testRoleDirectoriesAndFlatRoleModulesPassWithoutReadingBodies(): void
    {
        $this->file('src/app/service/order/submit.py', 'not valid Python syntax !');
        $this->file('src/app/controller.py');
        $this->file('src/app/__init__.py');
        $this->file('src/app/__main__.py');
        $this->file('src/app/__version__.py');
        self::assertSame('passed', $this->check()->status);
    }

    public function testSubjectFirstFails(): void
    {
        $this->file('src/app/order/service/submit.py');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('canon.001.python.technical_role_first', $result->rule);
        self::assertSame(['src/app/order/service/submit.py hides a known technical role after order.'], $result->evidence);
    }

    public function testUnknownRolesAndFlatSubjectModulesWarn(): void
    {
        $this->file('src/app/custom_role/operation.py');
        $this->file('src/app/order.py');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testMultipleNonOverlappingPackagesPass(): void
    {
        $this->file('src/app/service.py');
        $this->file('src/other/reader.py');
        self::assertSame('passed', $this->check(['src/app', 'src/other'])->status);
    }

    public function testInvalidOverlappingAndEmptyRootsFail(): void
    {
        $this->file('src/app/service/submit.py');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['missing'], ['../outside'], ['src/app', 'src/app'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testOnlyPythonPathsAndIndependentRegistrySelection(): void
    {
        $this->file('src/app/unknown/Example.php');
        $this->file('src/app/service.py');
        self::assertSame('passed', $this->check()->status);
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.001.python.technical_role_first']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon001TechnicalRoleFirstRule::class, $rules[0]);
        self::assertNotContains('canon.001.python.technical_role_first', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $path, string $contents = ''): void
    {
        $file = $this->root.'/'.$path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, $contents);
    }

    private function check(mixed $roots = ['src/app']): GateRuleResult
    {
        return (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root, [
            'component' => ['python_source_roots' => $roots],
        ]));
    }
}
