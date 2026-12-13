<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon046VendorIdentityRule;
use PHPUnit\Framework\TestCase;

final class Canon046VendorIdentityRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon046-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/DTO', 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_file($this->root.'/src/DTO/OwnershipDTO.php')) {
            unlink($this->root.'/src/DTO/OwnershipDTO.php');
        }
        @rmdir($this->root.'/src/DTO');
        @rmdir($this->root.'/src');
        @rmdir($this->root);
    }

    public function testVendorIdentityVocabularyPasses(): void
    {
        file_put_contents($this->root.'/src/DTO/OwnershipDTO.php', "<?php\nfinal readonly class OwnershipDTO { public function __construct(public string \$vendorId) {} }\n");

        self::assertSame('passed', (new Canon046VendorIdentityRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testTenantIdentityAliasFails(): void
    {
        file_put_contents($this->root.'/src/DTO/OwnershipDTO.php', "<?php\nfinal readonly class OwnershipDTO { public function __construct(public string \$tenantId) {} }\n");

        self::assertSame('failed', (new Canon046VendorIdentityRule())->check(new GateRuleContext($this->root))->status);
    }
}
