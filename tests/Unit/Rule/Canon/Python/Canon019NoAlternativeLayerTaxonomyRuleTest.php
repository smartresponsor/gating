<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\Python\Canon019NoAlternativeLayerTaxonomyRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon019NoAlternativeLayerTaxonomyRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon019-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
        file_put_contents($this->root.'/src/app/service.py', 'not valid Python syntax !');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testForbiddenDirectoriesIncludingEmptyAndPluralVariantsFail(): void
    {
        foreach (['domain', 'Application', 'infrastructure', 'ports', 'adapters', 'Adaptor'] as $layer) {
            mkdir($this->root.'/src/app/'.$layer);
        }
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('canon.019.python.no_alternative_layer_taxonomy', $result->rule);
        self::assertCount(6, $result->evidence);
        self::assertContains('src/app/adapters/ is a competing architecture layer root.', $result->evidence);
    }

    public function testDeeperContextAndTerminalModulesDoNotViolateRootRule(): void
    {
        mkdir($this->root.'/src/app/service/domain', 0700, true);
        file_put_contents($this->root.'/src/app/service/domain/load.py', '');
        file_put_contents($this->root.'/src/app/domain.py', '');
        mkdir($this->root.'/src/Domain');
        self::assertSame('passed', $this->check()->status);
    }

    public function testEveryDeclaredPackageIsChecked(): void
    {
        mkdir($this->root.'/src/other/adapter', 0700, true);
        file_put_contents($this->root.'/src/other/service.py', '');
        $result = $this->check(['src/app', 'src/other']);
        self::assertSame('failed', $result->status);
        self::assertSame(['src/other/adapter/ is a competing architecture layer root.'], $result->evidence);
    }

    public function testInvalidEmptyAndOverlappingScopesFail(): void
    {
        mkdir($this->root.'/src/app/service');
        file_put_contents($this->root.'/src/app/service/load.py', '');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['missing'], ['../outside'], ['src/app', 'src/app'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentSelectionAndLegacyIsolation(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.019.python.no_alternative_layer_taxonomy']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon019NoAlternativeLayerTaxonomyRule::class, $rules[0]);
        self::assertNotContains('canon.019.python.no_alternative_layer_taxonomy', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
        self::assertSame('passed', $this->check()->status);
    }

    private function check(mixed $roots = ['src/app']): GateRuleResult
    {
        return (new Canon019NoAlternativeLayerTaxonomyRule())->check(new GateRuleContext($this->root, [
            'component' => ['python_source_roots' => $roots],
        ]));
    }
}
