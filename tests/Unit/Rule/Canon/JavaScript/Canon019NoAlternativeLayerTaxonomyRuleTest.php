<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\JavaScript\Canon019NoAlternativeLayerTaxonomyRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon019NoAlternativeLayerTaxonomyRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon019-javascript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testEmptyForbiddenRootDirectoriesFail(): void
    {
        $this->file('service/load.js');
        foreach (['Domain', 'applications', 'Infrastructure', 'PORTS', 'Adapter', 'adaptors'] as $directory) {
            mkdir($this->root.'/src/app/'.$directory);
        }
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertCount(6, $result->evidence);
        self::assertContains('src/app/Domain/ is a competing architecture layer root.', $result->evidence);
    }

    public function testDeeperContextAndTerminalModulesAreNotRootLayers(): void
    {
        $this->file('service/domain/load.js');
        $this->file('application.js');
        self::assertSame('passed', $this->check()->status);
    }

    public function testEveryDeclaredRootIsChecked(): void
    {
        $this->file('service/load.js');
        mkdir($this->root.'/src/other/adapter', 0700, true);
        file_put_contents($this->root.'/src/other/service.js', '');
        $result = $this->check(['src/app', 'src/other']);
        self::assertSame('failed', $result->status);
        self::assertSame(['src/other/adapter/ is a competing architecture layer root.'], $result->evidence);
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
        $rules = $registry->only(['canon.019.javascript.no_alternative_layer_taxonomy']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon019NoAlternativeLayerTaxonomyRule::class, $rules[0]);
        self::assertNotContains('canon.019.javascript.no_alternative_layer_taxonomy', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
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
        return (new Canon019NoAlternativeLayerTaxonomyRule())->check(new GateRuleContext($this->root, [
            'component' => ['javascript_source_roots' => $roots],
        ]));
    }
}
