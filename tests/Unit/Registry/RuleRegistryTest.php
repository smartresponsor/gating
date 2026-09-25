<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Registry;

use App\Gating\Registry\GateRuleRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Protects the canonical rule registrations that must remain directly executable.
 */
final class RuleRegistryTest extends TestCase
{
    public function testRequiredCanonRulesAreRegistered(): void
    {
        $ids = (new GateRuleRegistry())->ids();

        self::assertContains('canon.039.php_test_tooling', $ids);
        self::assertContains('canon.040.php_test_coverage', $ids);
        self::assertContains('canon.045.development_composer_repository_closure', $ids);
        self::assertContains('canon.046.vendor_identity', $ids);
        self::assertContains('canon.047.repository_owns_doctrine_manager', $ids);
        self::assertContains('canon.048.entity_does_not_cross_async_boundary', $ids);
        self::assertContains('canon.049.entity_has_no_orchestration_dependency', $ids);
        self::assertContains('canon.050.no_runtime_container_access', $ids);
        self::assertContains('canon.051.repository_has_no_orchestration_dependency', $ids);
        self::assertContains('canon.052.gating_integration', $ids);
        self::assertContains('canon.053.sibling_composer_symlink_isolation', $ids);
        self::assertContains('canon.054.doctrine_physical_identifier_naming', $ids);
        self::assertContains('canon.055.platform_identity_terminology', $ids);
    }
}
