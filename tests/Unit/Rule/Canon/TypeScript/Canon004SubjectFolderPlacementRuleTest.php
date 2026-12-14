<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\TypeScript\Canon004SubjectFolderPlacementRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon004SubjectFolderPlacementRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon004-typescript-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testDirectContextAndTerminalOperationNamesPass(): void
    {
        $this->file('service/category/create.ts');
        $this->file('service/billing.ts');
        $this->file('service/category/operation.ts');
        $this->file('service/category.ts');
        self::assertSame('passed', $this->check()->status);
    }

    public function testOperationDirectoriesFailWithoutExceptionOrSubjectVocabulary(): void
    {
        $this->file('service/operation/category/create.ts');
        $this->file('service/billing/OPERATIONS/create.ts');
        foreach ([[], ['category', 'billing', 'operation']] as $tokens) {
            $result = $this->check(['src/app'], $tokens);
            self::assertSame('failed', $result->status);
            self::assertCount(2, $result->evidence);
            self::assertContains('src/app/service/operation/category/create.ts contains prohibited Operation/Operations directory operation.', $result->evidence);
        }
    }

    public function testSubjectFirstFailsWithoutInvokingOtherRules(): void
    {
        $this->file('Category/service/create.ts');
        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertSame('canon.004.typescript.subject_folder_placement', $result->rule);
        self::assertSame(['src/app/Category/service/create.ts places subject Category before the technical role.'], $result->evidence);
    }

    public function testOtherStackIsNotScannedAndMissingVocabularySkips(): void
    {
        $this->file('category/service/foreign.php');
        $this->file('service/create.ts');
        self::assertSame('passed', $this->check()->status);
        self::assertSame('skipped', $this->check(['src/app'], [])->status);
    }

    public function testScopeFailuresAreNotGreen(): void
    {
        $this->file('service/create.ts');
        mkdir($this->root.'/src/empty');
        foreach ([null, [], ['../outside'], ['/tmp'], ['src/app', 'src/app/service'], ['src/app', 'src/empty'], ['src/missing']] as $roots) {
            self::assertSame('failed', $this->check($roots)->status);
        }
    }

    public function testIndependentRegistrySelection(): void
    {
        $registry = new GateRuleRegistry();
        $rules = $registry->only(['canon.004.typescript.subject_folder_placement']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon004SubjectFolderPlacementRule::class, $rules[0]);
        self::assertNotContains('canon.004.typescript.subject_folder_placement', array_map(static fn ($rule) => $rule->id(), $registry->only([])));
    }

    private function file(string $path): void
    {
        $file = $this->root.'/src/app/'.$path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
        file_put_contents($file, 'intentionally not parsed');
    }

    private function check(mixed $roots = ['src/app'], array $tokens = ['category', 'billing']): GateRuleResult
    {
        return (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext($this->root, [
            'component' => ['typescript_source_roots' => $roots, 'subject_tokens' => $tokens],
        ]));
    }
}
