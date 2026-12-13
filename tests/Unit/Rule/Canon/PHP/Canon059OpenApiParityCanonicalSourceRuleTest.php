<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon059OpenApiParityCanonicalSourceRule;
use PHPUnit\Framework\TestCase;

final class Canon059OpenApiParityCanonicalSourceRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon059-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/config/routes', 0777, true);
        mkdir($this->root.'/config/openapi', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode([
            'name' => 'billing/billing',
            'autoload' => ['psr-4' => ['App\\Billing\\' => 'src/']],
        ], JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testExternalApiOpenApiParityHasCanonicalSource(): void
    {
        $this->writeRoute();
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon059OpenApiParityCanonicalSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testExternalApiWithOnlyPublishedOpenApiArtifactFails(): void
    {
        $this->writeRoute();
        mkdir($this->root.'/public', 0777, true);
        file_put_contents($this->root.'/public/openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon059OpenApiParityCanonicalSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('public/openapi.yaml', implode(' | ', $result->evidence));
    }

    public function testNoExternalApiRouteSkips(): void
    {
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon059OpenApiParityCanonicalSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    private function writeRoute(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', "billing_invoice:\n  path: /api/v1/billing/invoices\n");
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
