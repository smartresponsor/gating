<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon058CanonicalOpenApiSourceRule;
use PHPUnit\Framework\TestCase;

final class Canon058CanonicalOpenApiSourceRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon058-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/config/openapi', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode([
            'name' => 'cruding/crud',
            'autoload' => ['psr-4' => ['App\\Cruding\\' => 'src/']],
        ], JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testSubjectPrefixedConfigOpenApiYamlPasses(): void
    {
        file_put_contents($this->root.'/config/openapi/crud_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon058CanonicalOpenApiSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testGenericOpenApiFilenameFails(): void
    {
        file_put_contents($this->root.'/config/openapi/openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon058CanonicalOpenApiSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('config/openapi/crud_*_openapi.yaml', implode(' | ', $result->evidence));
    }

    public function testRootApiOpenApiFailsWithoutCanonicalSource(): void
    {
        mkdir($this->root.'/api', 0777, true);
        file_put_contents($this->root.'/api/openapi.yaml', "openapi: 3.0.0\npaths: {}\n");

        $result = (new Canon058CanonicalOpenApiSourceRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('api/openapi.yaml is not a canonical OpenAPI source', implode(' | ', $result->evidence));
    }

    public function testGeneratedArtifactWarnsWhenCanonicalSourceIsDeclared(): void
    {
        mkdir($this->root.'/public', 0777, true);
        file_put_contents($this->root.'/config/openapi/crud_openapi.yaml', "openapi: 3.0.0\npaths: {}\n");
        file_put_contents($this->root.'/public/openapi.json', "{}\n");

        $result = (new Canon058CanonicalOpenApiSourceRule())->check(new GateRuleContext($this->root, [
            'canonical_openapi_path' => 'config/openapi/crud_openapi.yaml',
        ]));

        self::assertSame('warning', $result->status);
        self::assertStringContainsString('public/openapi.json is generated/published OpenAPI artifact', implode(' | ', $result->evidence));
    }

    public function testMissingDeclaredCanonicalSourceFails(): void
    {
        $result = (new Canon058CanonicalOpenApiSourceRule())->check(new GateRuleContext($this->root, [
            'canonical_openapi_path' => 'config/openapi/crud_openapi.yaml',
        ]));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('declared canonical source config/openapi/crud_openapi.yaml does not exist', implode(' | ', $result->evidence));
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
