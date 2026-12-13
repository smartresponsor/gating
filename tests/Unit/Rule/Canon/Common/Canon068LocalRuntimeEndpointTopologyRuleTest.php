<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\Common\Canon068LocalRuntimeEndpointTopologyRule;
use PHPUnit\Framework\TestCase;

final class Canon068LocalRuntimeEndpointTopologyRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon068-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testAppHostRequiresCanonicalPort8000(): void
    {
        $this->put('composer.json', (string) json_encode(['name' => 'smartresponsing/app']));
        $this->put('config/packages/routing.yaml', "base_uri: 'http://127.0.0.1:8000'\n");
        $this->put('playwright.config.ts', "baseURL: 'http://127.0.0.1:8000'\n");
        $this->put('deploy/dev/up.ps1', "127.0.0.1:8000\n");

        $result = (new Canon068LocalRuntimeEndpointTopologyRule())->check(new GateRuleContext($this->root));
        self::assertSame('passed', $result->status);

        $this->put('config/packages/routing.yaml', "base_uri: 'http://127.0.0.1:8080'\n");
        $result = (new Canon068LocalRuntimeEndpointTopologyRule())->check(new GateRuleContext($this->root));
        self::assertSame('failed', $result->status);
    }

    public function testUnrelatedRepositoryIsSkipped(): void
    {
        $this->put('composer.json', (string) json_encode(['name' => 'ordering/order']));
        $result = (new Canon068LocalRuntimeEndpointTopologyRule())->check(new GateRuleContext($this->root));
        self::assertSame('skipped', $result->status);
    }

    private function put(string $relative, string $contents): void
    {
        $path = $this->root.'/'.$relative;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $contents);
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
