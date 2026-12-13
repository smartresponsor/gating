<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon056ExternalApiOpenApiParityRule;
use PHPUnit\Framework\TestCase;

final class Canon056ExternalApiOpenApiParityRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon056-'.bin2hex(random_bytes(4));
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

    public function testParityUsesCanon058CanonicalSource(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [POST]\n");
        $this->writeCanonicalOpenApi("/api/v1/billing/invoices:\n    post: {}\n");

        $result = (new Canon056ExternalApiOpenApiParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testParityIgnoresPublishedArtifactWithoutCanonicalSource(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [POST]\n");
        mkdir($this->root.'/public', 0777, true);
        file_put_contents($this->root.'/public/openapi.yaml', "openapi: 3.0.0\npaths:\n  /api/v1/billing/invoices:\n    post: {}\n");

        $result = (new Canon056ExternalApiOpenApiParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('no canonical OpenAPI document was discovered', $result->message);
    }

    public function testMethodDriftDoesNotAffectPathParity(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [GET, POST]\n");
        $this->writeCanonicalOpenApi("/api/v1/billing/invoices:\n    get: {}\n");

        $result = (new Canon056ExternalApiOpenApiParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testMalformedCanonicalOpenApiFailsInsteadOfPassingEmptyParity(): void
    {
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: [\n");

        $result = (new Canon056ExternalApiOpenApiParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('could not be read deterministically', $result->message);
        self::assertStringContainsString('billing_openapi.yaml', implode(' | ', $result->evidence));
    }

    private function writeRoutes(string $yaml): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', $yaml);
    }

    private function writeCanonicalOpenApi(string $paths): void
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
