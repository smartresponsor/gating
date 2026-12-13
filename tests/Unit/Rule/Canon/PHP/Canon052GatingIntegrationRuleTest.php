<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon052GatingIntegrationRule;
use PHPUnit\Framework\TestCase;

final class Canon052GatingIntegrationRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon052-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($this->root);
        }
    }

    public function testOwnerSelfVerificationPasses(): void
    {
        mkdir($this->root.'/bin', 0777, true);
        file_put_contents($this->root.'/bin/gating', '#!/usr/bin/env php');
        $this->writeComposer([
            'name' => 'gating/gate',
            'scripts' => ['gate' => '@php bin/gating check --target=.', 'quality' => ['@gate']],
        ]);

        self::assertSame('passed', (new Canon052GatingIntegrationRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testOwnerRejectsLegacyDuplicatedRuntimeUnderDotGating(): void
    {
        mkdir($this->root.'/bin', 0777, true);
        mkdir($this->root.'/.gating/src', 0777, true);
        file_put_contents($this->root.'/bin/gating', '#!/usr/bin/env php');
        $this->writeComposer([
            'name' => 'gating/gate',
            'scripts' => ['gate' => '@php bin/gating check --target=.', 'quality' => ['@gate']],
        ]);

        $result = (new Canon052GatingIntegrationRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('legacy duplicated package runtime', implode(' | ', $result->evidence));
    }

    public function testCanonicalConsumerRequiresStandardGatingContract(): void
    {
        $this->writeComposer([
            'name' => 'example/example',
            'autoload' => ['psr-4' => ['App\\Example\\' => 'src/']],
            'scripts' => ['quality' => ['@test']],
        ]);

        $result = (new Canon052GatingIntegrationRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('require-dev', implode(' | ', $result->evidence));
        self::assertStringContainsString('composer.prod.json', implode(' | ', $result->evidence));
    }

    public function testCanonicalConsumerRejectsMirroredRuntimeInsideArtifactSurface(): void
    {
        $this->writeValidConsumerComposer();
        mkdir($this->root.'/.gating/src', 0777, true);
        file_put_contents($this->root.'/.gating/src/LegacyMirror.php', '<?php');

        $result = (new Canon052GatingIntegrationRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('artifact-only', implode(' | ', $result->evidence));
    }

    public function testCanonicalConsumerAllowsGeneratedArtifactDirectories(): void
    {
        $this->writeValidConsumerComposer();
        mkdir($this->root.'/.gating/artifacts', 0777, true);
        file_put_contents($this->root.'/.gating/artifacts/report.json', '{}');

        self::assertSame('passed', (new Canon052GatingIntegrationRule())->check(new GateRuleContext($this->root))->status);
    }

    private function writeValidConsumerComposer(): void
    {
        $this->writeComposer([
            'name' => 'example/example',
            'autoload' => ['psr-4' => ['App\\Example\\' => 'src/']],
            'require-dev' => ['gating/gate' => 'dev-master'],
            'repositories' => [[
                'type' => 'path',
                'url' => '../Gating',
                'options' => ['symlink' => true],
            ]],
            'scripts' => [
                'gate' => '@php vendor/bin/gating check --target=.',
                'quality' => ['@gate'],
            ],
        ]);
        file_put_contents($this->root.'/composer.prod.json', json_encode([
            'require-dev' => ['gating/gate' => 'dev-master'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<string, mixed> $composer */
    private function writeComposer(array $composer): void
    {
        file_put_contents($this->root.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
