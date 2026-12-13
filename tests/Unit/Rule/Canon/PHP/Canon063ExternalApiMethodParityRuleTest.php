<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon063ExternalApiMethodParityRule;
use PHPUnit\Framework\TestCase;

final class Canon063ExternalApiMethodParityRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon063-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/config/routes', 0777, true);
        mkdir($this->root.'/config/openapi', 0777, true);
        mkdir($this->root.'/src/Controller', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode([
            'name' => 'billing/billing',
            'autoload' => ['psr-4' => ['App\\Billing\\' => 'src/']],
        ], JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testRuntimeAndOpenApiMethodsMirrorBidirectionally(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [GET, POST]\n");
        $this->writeOpenApi("/api/v1/billing/invoices:\n    get: {}\n    post: {}\n");

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testRuntimeOperationMissingFromOpenApiFails(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [GET, POST]\n");
        $this->writeOpenApi("/api/v1/billing/invoices:\n    get: {}\n");

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('runtime operation missing from OpenAPI: POST /api/v1/billing/invoices', implode(' | ', $result->evidence));
    }

    public function testOpenApiOperationMissingFromRuntimeFails(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n  methods: [GET]\n");
        $this->writeOpenApi("/api/v1/billing/invoices:\n    get: {}\n    patch: {}\n");

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('OpenAPI operation missing from runtime: PATCH /api/v1/billing/invoices', implode(' | ', $result->evidence));
    }

    public function testUnboundedRuntimeExternalApiRouteFails(): void
    {
        $this->writeRoutes("billing_invoice:\n  path: /api/v1/billing/invoices\n");
        $this->writeOpenApi("/api/v1/billing/invoices:\n    get: {}\n");

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('no explicit HTTP methods', implode(' | ', $result->evidence));
    }

    public function testGrammarBackedRouteWarnsInsteadOfGuessing(): void
    {
        $this->writeRoutes("crud_api:\n  path: /api/{apiVersion}/{crudPath}\n  methods: [GET, POST]\n");
        $this->writeOpenApi('');

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('warning', $result->status);
        self::assertStringContainsString('operation inventory provider', implode(' | ', $result->evidence));
    }

    public function testAttributeRouteMethodsParticipateInParity(): void
    {
        file_put_contents($this->root.'/src/Controller/BillingController.php', <<<'PHP'
<?php

use Symfony\Component\Routing\Attribute\Route;

final class BillingController
{
    #[Route('/api/v1/billing/invoices/{id}', methods: ['GET', 'DELETE'])]
    public function invoice(): void
    {
    }
}
PHP);
        $this->writeOpenApi("/api/v1/billing/invoices/{id}:\n    get: {}\n    delete: {}\n");

        $result = (new Canon063ExternalApiMethodParityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    private function writeRoutes(string $yaml): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', $yaml);
    }

    private function writeOpenApi(string $paths): void
    {
        if ('' === $paths) {
            file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

            return;
        }

        $indented = str_replace("\n", "\n  ", rtrim($paths));
        file_put_contents($this->root.'/config/openapi/billing_openapi.yaml', "openapi: 3.0.0\npaths:\n  ".$indented."\n");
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
