<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon045DevelopmentComposerRepositoryClosureRule;
use PHPUnit\Framework\TestCase;

final class Canon045DevelopmentComposerRepositoryClosureRuleTest extends TestCase
{
    private string $root;
    private string $workspace;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir().'/gating-canon045-'.bin2hex(random_bytes(4));
        $this->root = $this->workspace.'/Root';
        mkdir($this->root, 0777, true);
        mkdir($this->workspace.'/Child', 0777, true);
        mkdir($this->workspace.'/Leaf', 0777, true);

        $this->writeComposer($this->workspace.'/Leaf', ['name' => 'leaf/leaf']);
        $this->writeComposer($this->workspace.'/Child', [
            'name' => 'child/child',
            'require' => ['leaf/leaf' => 'dev-master'],
            'repositories' => [['type' => 'path', 'url' => '../Leaf', 'options' => ['symlink' => true]]],
        ]);
    }

    protected function tearDown(): void
    {
        foreach (['Root', 'Child', 'Leaf'] as $dir) {
            @unlink($this->workspace.'/'.$dir.'/composer.json');
            @rmdir($this->workspace.'/'.$dir);
        }
        @rmdir($this->workspace);
    }

    public function testMissingTransitiveRootRepositoryFails(): void
    {
        $this->writeComposer($this->root, [
            'name' => 'root/root',
            'repositories' => [['type' => 'path', 'url' => '../Child', 'options' => ['symlink' => true]]],
        ]);

        self::assertSame('failed', (new Canon045DevelopmentComposerRepositoryClosureRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testRootPackageDoesNotRequireAPathRepositoryToItself(): void
    {
        $this->writeComposer($this->root, [
            'name' => 'root/root',
            'repositories' => [['type' => 'path', 'url' => '../Child', 'options' => ['symlink' => true]]],
        ]);
        $this->writeComposer($this->workspace.'/Child', [
            'name' => 'child/child',
            'require' => ['root/root' => 'dev-master'],
            'repositories' => [['type' => 'path', 'url' => '../Root', 'options' => ['symlink' => true]]],
        ]);

        self::assertSame('passed', (new Canon045DevelopmentComposerRepositoryClosureRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testCompleteRootRepositoryClosurePasses(): void
    {
        $this->writeComposer($this->root, [
            'name' => 'root/root',
            'repositories' => [
                ['type' => 'path', 'url' => '../Child', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Leaf', 'options' => ['symlink' => true]],
            ],
        ]);

        self::assertSame('passed', (new Canon045DevelopmentComposerRepositoryClosureRule())->check(new GateRuleContext($this->root))->status);
    }

    /** @param array<string, mixed> $composer */
    private function writeComposer(string $directory, array $composer): void
    {
        file_put_contents($directory.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
