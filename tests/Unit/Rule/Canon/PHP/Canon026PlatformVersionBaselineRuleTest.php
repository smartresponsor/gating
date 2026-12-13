<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon026PlatformVersionBaselineRule;
use PHPUnit\Framework\TestCase;

final class Canon026PlatformVersionBaselineRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon026-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->root.'/composer.json');
        @rmdir($this->root);
    }

    public function testSymfonyUxPackagesUseTheirOwnMajorVersioning(): void
    {
        $this->writeComposer([
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.1',
                'symfony/ux-live-component' => '^3.0',
                'symfony/ux-turbo' => '^3.0',
            ],
        ]);

        self::assertSame('passed', (new Canon026PlatformVersionBaselineRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testIndependentlyVersionedSymfonyBundlesAreExcludedFromFrameworkBaseline(): void
    {
        $this->writeComposer([
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.1',
                'symfony/stimulus-bundle' => '^2.35',
                'symfony/webpack-encore-bundle' => '^2.0',
                'symfony/mercure-bundle' => '^0.3',
            ],
        ]);

        self::assertSame('passed', (new Canon026PlatformVersionBaselineRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testSymfonyContractsAndPolyfillsUseIndependentVersioning(): void
    {
        $this->writeComposer([
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.1',
                'symfony/event-dispatcher-contracts' => '^3.6',
                'symfony/service-contracts' => '^3.6',
                'symfony/polyfill-php84' => '^1.31',
            ],
        ]);

        self::assertSame('passed', (new Canon026PlatformVersionBaselineRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testSymfonyFrameworkBelow81StillFails(): void
    {
        $this->writeComposer([
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.0',
            ],
        ]);

        self::assertSame('failed', (new Canon026PlatformVersionBaselineRule())->check(new GateRuleContext($this->root))->status);
    }

    /** @param array<string, mixed> $composer */
    private function writeComposer(array $composer): void
    {
        file_put_contents($this->root.'/composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
