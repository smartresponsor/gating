<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\Canon064FailureContractOwnershipRule;
use App\Gating\Rule\Canon\Canon065NoFrameworkFailureReimplementationRule;
use App\Gating\Rule\Canon\Canon066FailureDeclarationInventoryRule;
use PHPUnit\Framework\TestCase;

final class Canon064To066FailingArchitectureRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-failing-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode(['name' => 'failing/failure'], JSON_PRETTY_PRINT));
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testCanon064RejectsReverseConsumerNamespaceDependency(): void
    {
        file_put_contents($this->root.'/src/Leak.php', "<?php\nnamespace App\\Failing;\nuse App\\Billing\\InvoiceService;\n");

        $result = (new Canon064FailureContractOwnershipRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
    }

    public function testCanon065RejectsFrameworkReplacementDeclaration(): void
    {
        file_put_contents($this->root.'/src/CustomHttpException.php', "<?php\nnamespace App\\Failing;\nclass CustomHttpException {}\n");

        $result = (new Canon065NoFrameworkFailureReimplementationRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
    }

    public function testCanon066PassesWithRequiredOwnerPrimitives(): void
    {
        foreach ([
            'src/Contract/FailureProviderInterface.php',
            'src/Contract/OperationFailureInventoryProviderInterface.php',
            'src/DTO/FailureDefinitionDTO.php',
            'src/DTO/OperationFailureInventoryDTO.php',
            'src/Registry/FailureRegistry.php',
            'src/Inventory/OperationFailureInventory.php',
            'src/Inventory/OperationFailureInventoryExporter.php',
        ] as $relative) {
            $path = $this->root.'/'.$relative;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            file_put_contents($path, "<?php\n");
        }

        $result = (new Canon066FailureDeclarationInventoryRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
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
