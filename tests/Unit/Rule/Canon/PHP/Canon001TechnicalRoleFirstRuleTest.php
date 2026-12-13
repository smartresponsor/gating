<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon001TechnicalRoleFirstRule;
use PHPUnit\Framework\TestCase;

final class Canon001TechnicalRoleFirstRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon001-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Accessor/Crud', 0777, true);
        mkdir($this->root.'/src/Writer/Admin', 0777, true);
        mkdir($this->root.'/src/Invoice/Service', 0777, true);
        mkdir($this->root.'/src/Catalog/Admin', 0777, true);
        mkdir($this->root.'/src/ServiceTrait/Admin', 0777, true);
        mkdir($this->root.'/src/Projection', 0777, true);
        mkdir($this->root.'/src/Calculator', 0777, true);
        mkdir($this->root.'/src/CalculatorInterface', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach ([
            'src/Accessor/Crud/ManageEntityFieldAccessor.php',
            'src/Writer/Admin/ManageGeneratedCrudControllerWriter.php',
            'src/Invoice/Service/InvoiceCalculator.php',
            'src/Catalog/Admin/AdministrationServiceToolCatalog.php',
            'src/ServiceTrait/Admin/AdministrationServiceSectionAnchorSyncToolHandlerTrait.php',
            'src/Projection/VendorPublicProfileSummary.php',
            'src/Calculator/CommissionCalculationEngine.php',
            'src/CalculatorInterface/CommissionCalculationEngineInterface.php',
        ] as $relative) {
            @unlink($this->root.'/'.$relative);
        }

        @rmdir($this->root.'/src/Accessor/Crud');
        @rmdir($this->root.'/src/Accessor');
        @rmdir($this->root.'/src/Writer/Admin');
        @rmdir($this->root.'/src/Writer');
        @rmdir($this->root.'/src/Invoice/Service');
        @rmdir($this->root.'/src/Invoice');
        @rmdir($this->root.'/src/Catalog/Admin');
        @rmdir($this->root.'/src/Catalog');
        @rmdir($this->root.'/src/ServiceTrait/Admin');
        @rmdir($this->root.'/src/ServiceTrait');
        @rmdir($this->root.'/src/Projection');
        @rmdir($this->root.'/src/Calculator');
        @rmdir($this->root.'/src/CalculatorInterface');
        @rmdir($this->root.'/src');
        @rmdir($this->root);
    }

    public function testLegitimateTechnicalRoleRootsPass(): void
    {
        file_put_contents($this->root.'/src/Accessor/Crud/ManageEntityFieldAccessor.php', "<?php\nfinal class ManageEntityFieldAccessor {}\n");
        file_put_contents($this->root.'/src/Writer/Admin/ManageGeneratedCrudControllerWriter.php', "<?php\nfinal class ManageGeneratedCrudControllerWriter {}\n");

        self::assertSame('passed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testUnknownButRoleShapedRootPasses(): void
    {
        file_put_contents($this->root.'/src/Catalog/Admin/AdministrationServiceToolCatalog.php', "<?php\nfinal class AdministrationServiceToolCatalog {}\n");

        self::assertSame('passed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testCompositeTechnicalRoleRootPasses(): void
    {
        file_put_contents(
            $this->root.'/src/ServiceTrait/Admin/AdministrationServiceSectionAnchorSyncToolHandlerTrait.php',
            "<?php\ntrait AdministrationServiceSectionAnchorSyncToolHandlerTrait {}\n",
        );

        self::assertSame('passed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testProjectionTechnicalRoleRootPasses(): void
    {
        file_put_contents($this->root.'/src/Projection/VendorPublicProfileSummary.php', "<?php\nfinal class VendorPublicProfileSummary {}\n");

        self::assertSame('passed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testCalculatorTechnicalRoleRootsPass(): void
    {
        file_put_contents($this->root.'/src/Calculator/CommissionCalculationEngine.php', "<?php\nfinal class CommissionCalculationEngine {}\n");
        file_put_contents($this->root.'/src/CalculatorInterface/CommissionCalculationEngineInterface.php', "<?php\ninterface CommissionCalculationEngineInterface {}\n");

        self::assertSame('passed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }

    public function testBusinessSubjectFirstRootStillFails(): void
    {
        file_put_contents($this->root.'/src/Invoice/Service/InvoiceCalculator.php', "<?php\nfinal class InvoiceCalculator {}\n");

        self::assertSame('failed', (new Canon001TechnicalRoleFirstRule())->check(new GateRuleContext($this->root))->status);
    }
}
