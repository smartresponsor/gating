<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\Canon052GatingIntegrationRule;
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

    /** @param array<string, mixed> $composer */
    private function writeComposer(array $composer): void
    {
        file_put_contents($this->root.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
