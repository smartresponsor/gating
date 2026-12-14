<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\TypeScript\Canon009ComponentHostBoundaryRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon009ComponentHostBoundaryRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon009-typescript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app/service', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testPrivateImportsFail(): void
    {
        $this->file("import x from '@host/private'; export {x} from '@host/private/loader'; import('@host/private/other');");
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertCount(3, $result->evidence);
    }

    public function testPublicPackageAndSimilarPrefixPassWithoutExecution(): void
    {
        $this->file("import x from '@host/private-public'; import y from '@host/contracts'; // import '@host/private'
throw new Error('never execute');");
        self::assertSame('passed', $this->check()->status);
    }

    public function testDynamicBindingIsReviewCandidate(): void
    {
        $this->file("require('@host/private/loader');");
        $result = $this->check();
        self::assertSame('warning', $result->status);
        self::assertCount(1, $result->evidence);
    }

    public function testMissingVocabularySkipsAndMalformedVocabularyFails(): void
    {
        self::assertSame('skipped', $this->check([], null)->status);
        foreach (['host', [''], ['../host'], [123]] as $prefixes) {
            self::assertSame('failed', $this->check($prefixes)->status);
        }
    }

    public function testConfiguredIncompleteScopeFails(): void
    {
        $this->file('function broken( {');
        self::assertSame('failed', $this->check()->status);
        $this->file('');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['missing'], ['src/app', 'src/app/service'], ['src/app', 'src/empty']] as $roots) {
            self::assertSame('failed', $this->check(['@host/private'], $roots)->status);
        }
    }

    public function testIndependentSelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.009.typescript.component_host_boundary']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon009ComponentHostBoundaryRule::class, $rules[0]);
        self::assertNotContains('canon.009.typescript.component_host_boundary', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $content): void
    {
        file_put_contents($this->root.'/src/app/service/load.ts', $content);
    }

    private function check(mixed $prefixes = ['@host/private'], mixed $roots = ['src/app']): GateRuleResult
    {
        return new Canon009ComponentHostBoundaryRule()->check(new GateRuleContext($this->root, [
            'component' => ['typescript_source_roots' => $roots, 'typescript_host_modules' => $prefixes],
        ]));
    }
}
