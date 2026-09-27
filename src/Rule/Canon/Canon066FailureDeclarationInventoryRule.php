<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;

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

        return [] === $missing
            ? $this->result('passed', 'Failing exposes explicit declaration and deterministic operation inventory primitives.')
            : $this->result('failed', 'Failing owner is missing deterministic declaration/inventory primitives.', $missing);
    }
}
