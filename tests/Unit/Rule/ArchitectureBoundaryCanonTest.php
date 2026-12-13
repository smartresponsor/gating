<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon048EntityDoesNotCrossAsyncBoundaryRule;
use App\Gating\Rule\Canon\PHP\Canon049EntityHasNoOrchestrationDependencyRule;
use App\Gating\Rule\Canon\PHP\Canon050NoRuntimeContainerAccessRule;
use App\Gating\Rule\Canon\PHP\Canon051RepositoryHasNoOrchestrationDependencyRule;
use PHPUnit\Framework\TestCase;

final class ArchitectureBoundaryCanonTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-boundary-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode([
            'autoload' => ['psr-4' => ['App\\' => 'src/']],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($this->root);
        }
    }

    public function testEntityCannotCrossMessageBoundary(): void
    {
        mkdir($this->root.'/src/Entity', 0777, true);
        mkdir($this->root.'/src/Message', 0777, true);
        file_put_contents($this->root.'/src/Entity/Order.php', "<?php\nnamespace App\\Entity;\nfinal class Order {}\n");
        file_put_contents($this->root.'/src/Message/ShipOrder.php', "<?php\nnamespace App\\Message;\nfinal readonly class ShipOrder { public function __construct(public string \$orderId) {} }\n");

        $rule = new Canon048EntityDoesNotCrossAsyncBoundaryRule();
        self::assertSame('passed', $rule->check(new GateRuleContext($this->root))->status);

        file_put_contents($this->root.'/src/Message/ShipOrder.php', "<?php\nnamespace App\\Message;\nuse App\\Entity\\Order;\nfinal readonly class ShipOrder { public function __construct(public Order \$order) {} }\n");
        self::assertSame('failed', $rule->check(new GateRuleContext($this->root))->status);
    }

    public function testEntityCannotDependOnOrchestrationService(): void
    {
        mkdir($this->root.'/src/Entity', 0777, true);
        file_put_contents($this->root.'/src/Entity/Order.php', "<?php\nnamespace App\\Entity;\nfinal class Order {}\n");
        $rule = new Canon049EntityHasNoOrchestrationDependencyRule();
        self::assertSame('passed', $rule->check(new GateRuleContext($this->root))->status);

        file_put_contents($this->root.'/src/Entity/Order.php', "<?php\nnamespace App\\Entity;\nuse App\\Service\\PricingService;\nfinal class Order { public function __construct(private PricingService \$pricing) {} }\n");
        self::assertSame('failed', $rule->check(new GateRuleContext($this->root))->status);
    }

    public function testRuntimeContainerAccessIsRestrictedToBootstrapIntegration(): void
    {
        mkdir($this->root.'/src/DependencyInjection', 0777, true);
        mkdir($this->root.'/src/Service', 0777, true);
        file_put_contents($this->root.'/src/DependencyInjection/Extension.php', "<?php\nnamespace App\\DependencyInjection;\nuse Psr\\Container\\ContainerInterface;\nfinal class Extension { public function __construct(private ContainerInterface \$container) {} }\n");
        $rule = new Canon050NoRuntimeContainerAccessRule();
        self::assertSame('passed', $rule->check(new GateRuleContext($this->root))->status);

        file_put_contents($this->root.'/src/Service/RuntimeService.php', "<?php\nnamespace App\\Service;\nuse Psr\\Container\\ContainerInterface;\nfinal class RuntimeService { public function __construct(private ContainerInterface \$container) {} }\n");
        self::assertSame('failed', $rule->check(new GateRuleContext($this->root))->status);
    }

    public function testRepositoryCannotDependOnOrchestrationService(): void
    {
        mkdir($this->root.'/src/Repository', 0777, true);
        file_put_contents($this->root.'/src/Repository/OrderRepository.php', "<?php\nnamespace App\\Repository;\nfinal class OrderRepository {}\n");
        $rule = new Canon051RepositoryHasNoOrchestrationDependencyRule();
        self::assertSame('passed', $rule->check(new GateRuleContext($this->root))->status);

        file_put_contents($this->root.'/src/Repository/OrderRepository.php', "<?php\nnamespace App\\Repository;\nuse App\\Service\\BillingService;\nfinal class OrderRepository { public function __construct(private BillingService \$billing) {} }\n");
        self::assertSame('failed', $rule->check(new GateRuleContext($this->root))->status);
    }
}
