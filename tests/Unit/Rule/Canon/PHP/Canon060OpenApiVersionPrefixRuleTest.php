<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon060OpenApiVersionPrefixRule;
use PHPUnit\Framework\TestCase;

final class Canon060OpenApiVersionPrefixRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon060-'.bin2hex(random_bytes(4));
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

    public function testCanonicalOpenApiVersionPrefixPasses(): void
    {
        $this->writeOpenApi("/api/v1/billing/invoices:\n    post: {}\n/api/v10/billing/reports:\n    get: {}\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testVersionInMiddleFails(): void
    {
        $this->writeOpenApi("/api/billing/v1/invoices:\n    post: {}\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('/api/billing/v1/invoices', implode(' | ', $result->evidence));
    }

    public function testInvalidVersionTokensAfterApiFail(): void
    {
        $this->writeOpenApi("/api/v0/billing:\n    get: {}\n/api/v01/billing:\n    get: {}\n/api/v100/billing:\n    get: {}\n/api/1/billing:\n    get: {}\n/api/version1/billing:\n    get: {}\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertCount(5, $result->evidence);
    }

    public function testUnversionedOpenApiApiPathIsSkippedForCompatibilityLifecycle(): void
    {
        $this->writeOpenApi("/api/billing/invoices:\n    get: {}\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    public function testPublishedArtifactIsNotUsedAsCanonicalOpenApiSource(): void
    {
        mkdir($this->root.'/public', 0777, true);
        file_put_contents($this->root.'/public/openapi.yaml', "openapi: 3.0.0\npaths:\n  /api/v1/billing/invoices:\n    post: {}\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    public function testMalformedCanonicalOpenApiFailsInsteadOfSkipping(): void
    {
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: [\n");

        $result = (new Canon060OpenApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('could not be parsed as YAML', $result->message);
        self::assertSame(['config/openapi/billing_openapi.yaml'], $result->evidence);
    }

    private function writeOpenApi(string $paths): void
    {
        $indented = str_replace("\n", "\n  ", rtrim($paths));
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths:\n  ".$indented."\n");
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
