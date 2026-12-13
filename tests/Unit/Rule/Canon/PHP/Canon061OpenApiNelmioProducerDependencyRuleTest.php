<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon061OpenApiNelmioProducerDependencyRule;
use PHPUnit\Framework\TestCase;

final class Canon061OpenApiNelmioProducerDependencyRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon061-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/config/openapi', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testRepositoryWithoutOpenApiIndicatorsSkips(): void
    {
        $this->writeComposer([]);

        $result = (new Canon061OpenApiNelmioProducerDependencyRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    public function testOpenApiConfigWithoutNelmioFails(): void
    {
        $this->writeComposer([]);
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon061OpenApiNelmioProducerDependencyRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('nelmio/api-doc-bundle', $result->message);
        self::assertStringContainsString('config/openapi/billing_openapi.yaml', implode(' | ', $result->evidence));
    }

    public function testOpenApiConfigWithNelmioPasses(): void
    {
        $this->writeComposer([
            'nelmio/api-doc-bundle' => '^5.0',
        ]);
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon061OpenApiNelmioProducerDependencyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testDeclaredOpenApiProfilePathRequiresNelmioEvenBeforeFileExists(): void
    {
        $this->writeComposer([]);

        $result = (new Canon061OpenApiNelmioProducerDependencyRule())->check(new GateRuleContext($this->root, [
            'canonical_openapi_path' => 'config/openapi/billing_openapi.yaml',
        ]));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('profile:canonical_openapi_path=config/openapi/billing_openapi.yaml', implode(' | ', $result->evidence));
    }

    /** @param array<string, string> $require */
    private function writeComposer(array $require): void
    {
        file_put_contents($this->root.'/composer.json', json_encode(['require' => $require], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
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
