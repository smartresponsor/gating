<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon057ExternalApiVersionPrefixRule;
use PHPUnit\Framework\TestCase;

final class Canon057ExternalApiVersionPrefixRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon057-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/config/routes', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testCanonicalVersionImmediatelyAfterApiPasses(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', <<<'YAML'
billing_invoice:
  path: /api/v1/billing/invoices
shipping_carriers:
  path: /api/v10/shipping/carriers
YAML);

        $result = (new Canon057ExternalApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testVersionInMiddleFails(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', <<<'YAML'
billing_invoice:
  path: /api/billing/v1/invoices
YAML);

        $result = (new Canon057ExternalApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('/api/billing/v1/invoices', implode(' | ', $result->evidence));
    }

    public function testInvalidVersionTokenAfterApiFails(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', <<<'YAML'
zero:
  path: /api/v0/vendor
leading_zero:
  path: /api/v01/vendor
too_large:
  path: /api/v100/vendor
numeric:
  path: /api/1/vendor
prose:
  path: /api/version1/vendor
YAML);

        $result = (new Canon057ExternalApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertCount(5, $result->evidence);
    }

    public function testUnversionedApiRoutesAreSkippedForCompatibilityLifecycle(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', <<<'YAML'
legacy:
  path: /api/vendor
YAML);

        $result = (new Canon057ExternalApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    public function testNonApiVersionLikePathsAreIgnored(): void
    {
        file_put_contents($this->root.'/config/routes/api.yaml', <<<'YAML'
web:
  path: /billing/v1/invoices
YAML);

        $result = (new Canon057ExternalApiVersionPrefixRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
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
