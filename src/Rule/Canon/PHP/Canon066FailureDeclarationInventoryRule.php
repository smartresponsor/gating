<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Requires the Failing owner to expose deterministic declaration and operation-inventory primitives.
 */
final class Canon066FailureDeclarationInventoryRule extends GateAbstractCanonRule
{
    /** @var list<string> */
    private const array REQUIRED_OWNER_FILES = [
        'src/Contract/FailureProviderInterface.php',
        'src/Contract/OperationFailureInventoryProviderInterface.php',
        'src/DTO/FailureDefinitionDTO.php',
        'src/DTO/OperationFailureInventoryDTO.php',
        'src/Registry/FailureRegistry.php',
        'src/Inventory/OperationFailureInventory.php',
        'src/Inventory/OperationFailureInventoryExporter.php',
    ];

    public function id(): string
    {
        return 'canon.066.failure_declaration_inventory';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $composer = json_decode((string) @file_get_contents($context->targetPath.'/composer.json'), true);
        if (!is_array($composer) || 'failing/failure' !== ($composer['name'] ?? null)) {
            return $this->result('skipped', 'Repository is not the failing/failure contract owner; consumer adoption is contextual during calibration.');
        }

        $missing = [];
        foreach (self::REQUIRED_OWNER_FILES as $relative) {
            if (!is_file($context->targetPath.'/'.$relative)) {
                $missing[] = $relative;
            }
        }

        if ([] !== $missing) {
            return $this->result('failed', 'Failing owner is missing deterministic declaration/inventory primitives.', $missing);
        }

        $violations = [];
        $dto = (string) file_get_contents($context->targetPath.'/src/DTO/OperationFailureInventoryDTO.php');
        $inventory = (string) file_get_contents($context->targetPath.'/src/Inventory/OperationFailureInventory.php');
        $exporter = (string) file_get_contents($context->targetPath.'/src/Inventory/OperationFailureInventoryExporter.php');

        if (1 !== preg_match('/public\\s+bool\\s+\\$complete\\s*=\\s*false/', $dto)) {
            $violations[] = 'OperationFailureInventoryDTO must default operation completeness to false.';
        }
        if (1 !== preg_match('/public\\s+function\\s+coverage\\s*\\(\\s*\\)\\s*:\\s*array/', $inventory)) {
            $violations[] = 'OperationFailureInventory must expose operation-level coverage independently of failure rows.';
        }
        if (1 !== preg_match('/SCHEMA_VERSION\\s*=\\s*2/', $exporter) || !str_contains($exporter, "'coverage' => \$coverage")) {
            $violations[] = 'OperationFailureInventoryExporter must expose schema v2 with explicit coverage.';
        }

        return [] === $violations
            ? $this->result('passed', 'Failing exposes deterministic failure inventory with explicit partial/complete coverage semantics.')
            : $this->result('failed', 'Failing completeness semantics are not canonical.', $violations);
    }
}
