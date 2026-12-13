<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon053SiblingComposerSymlinkIsolationRule;
use PHPUnit\Framework\TestCase;

final class Canon053SiblingComposerSymlinkIsolationRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon053-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->root.'/composer.json');
        @rmdir($this->root);
    }

    public function testCanonicalSiblingSymlinkExceptionsPass(): void
    {
        $this->writeComposer([
            'repositories' => [
                ['type' => 'path', 'url' => '../Gating', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Cruding', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Viewing', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Interfacing', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Collectioning', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Objecting', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Tabling', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Runtime', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Indexing', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Discovering', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Administering', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Accessing', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Configuring', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Failing', 'options' => ['symlink' => true]],
            ],
        ]);

        $result = (new Canon053SiblingComposerSymlinkIsolationRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testOtherSiblingSymlinkFailsWithoutComponentCatalog(): void
    {
        $this->writeComposer([
            'repositories' => [
                ['type' => 'path', 'url' => '../Faceting', 'options' => ['symlink' => true]],
            ],
        ]);

        $result = (new Canon053SiblingComposerSymlinkIsolationRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('../Faceting', implode(' | ', $result->evidence));
    }

    public function testAppCompositionHostMaySymlinkProductComponents(): void
    {
        $this->writeComposer([
            'name' => 'smartresponsing/app',
            'repositories' => [
                ['type' => 'path', 'url' => '../Faceting', 'options' => ['symlink' => true]],
                ['type' => 'path', 'url' => '../Billing', 'options' => ['symlink' => true]],
            ],
        ]);

        $result = (new Canon053SiblingComposerSymlinkIsolationRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testNonSymlinkPathRepositoryIsOutsideThisAtomicRule(): void
    {
        $this->writeComposer([
            'repositories' => [
                ['type' => 'path', 'url' => '../Faceting', 'options' => ['symlink' => false]],
            ],
        ]);

        $result = (new Canon053SiblingComposerSymlinkIsolationRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    /** @param array<string, mixed> $composer */
    private function writeComposer(array $composer): void
    {
        file_put_contents($this->root.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
