<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\JavaScript\Canon005MeaningfulNamespaceTokensRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon005MeaningfulNamespaceTokensRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon005-javascript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testDirectContextsAndSingleFileFamiliesPass(): void
    {
        foreach (['service/category/create.js', 'service/billing/calculate.js', 'builder/builder_invoice.js', 'value/read.js', 'service/application/data_source/read.js'] as $path) {
            $this->file($path);
        }
        self::assertSame('passed', $this->check()->status);
    }

    public function testKnownCeremonialSequencesAreWarningSeverityFailures(): void
    {
        $this->file('Service/Domain/Application/Data/load.js');
        $this->file('event/DOMAIN/load.js');
        $this->file('service/application/data/read.js');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('warning', $result->severity);
        self::assertCount(3, $result->evidence);
    }

    public function testAdjacentRepeatedDirectoriesWarnButTerminalNamesDoNot(): void
    {
        $this->file('service/billing/Billing/read.js');
        $this->file('builder/builder_invoice.js');
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(1, $result->evidence);
    }

    public function testInvalidScopeFailsAtErrorSeverityAndForeignFilesAreIgnored(): void
    {
        $this->file('service/category/read.js');
        $this->file('event/domain/read.php');
        self::assertSame('passed', $this->check()->status);
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['missing'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            $result = $this->check($roots);
            self::assertSame('failed', $result->status);
            self::assertSame('error', $result->severity);
        }
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.005.javascript.meaningful_namespace_tokens']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon005MeaningfulNamespaceTokensRule::class, $rules[0]);
        self::assertNotContains('canon.005.javascript.meaningful_namespace_tokens', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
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
        return new Canon005MeaningfulNamespaceTokensRule()->check(new GateRuleContext($this->root, [
            'component' => ['javascript_source_roots' => $roots],
        ]));
    }
}
