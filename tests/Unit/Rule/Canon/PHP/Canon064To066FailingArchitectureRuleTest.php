<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon064FailureContractOwnershipRule;
use App\Gating\Rule\Canon\PHP\Canon065NoFrameworkFailureReimplementationRule;
use App\Gating\Rule\Canon\PHP\Canon066FailureDeclarationInventoryRule;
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
        $files = [
            'src/Contract/FailureProviderInterface.php' => "<?php\n",
            'src/Contract/OperationFailureInventoryProviderInterface.php' => "<?php\n",
            'src/DTO/FailureDefinitionDTO.php' => "<?php\n",
            'src/DTO/OperationFailureInventoryDTO.php' => "<?php\nfinal readonly class OperationFailureInventoryDTO { public function __construct(public bool \$complete = false) {} }\n",
            'src/Registry/FailureRegistry.php' => "<?php\n",
            'src/Inventory/OperationFailureInventory.php' => "<?php\nfinal class OperationFailureInventory { public function coverage(): array { return []; } }\n",
            'src/Inventory/OperationFailureInventoryExporter.php' => "<?php\nfinal class OperationFailureInventoryExporter { public const int SCHEMA_VERSION = 2; public function export(): array { \$coverage = []; return ['coverage' => \$coverage]; } }\n",
        ];

        foreach ($files as $relative => $contents) {
            $path = $this->root.'/'.$relative;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            file_put_contents($path, $contents);
        }

        $result = (new Canon066FailureDeclarationInventoryRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testCanon066RejectsOwnerWithoutCompletenessSemantics(): void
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

        self::assertSame('failed', $result->status);
        self::assertSame('Failing completeness semantics are not canonical.', $result->message);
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
