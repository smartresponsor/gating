<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Console;

use App\Gating\Command\GateBaselineCommand;
use App\Gating\Command\GateCheckCommand;
use App\Gating\Command\GateDiscoverTargetsCommand;
use App\Gating\Command\GateExitCodesCommand;
use App\Gating\Command\GateExportPolicyCommand;
use App\Gating\Command\GateListRulesCommand;
use App\Gating\Command\GateSelfCheckCommand;
use App\Gating\Runner\GateRunner;
use App\Gating\Service\GatePolicyExportService;
use Symfony\Component\Console\Application;

/**
 * Provides the gating application implementation used by the Gating runtime and rule execution flow.
 */
final class GateApplication extends Application
{
    /**
     * Initializes the collaborators and immutable state required by this Gating component.
     */
    public function __construct(string $repoRoot)
    {
        parent::__construct('Gating Gate', '1.0.0');

        $runner = new GateRunner($repoRoot);
        $exporter = new GatePolicyExportService();
        $this->addCommands([
            new GateCheckCommand($runner),
            new GateDiscoverTargetsCommand($runner),
            new GateBaselineCommand($runner),
            new GateExportPolicyCommand($exporter, $runner),
            new GateListRulesCommand($runner),
            new GateSelfCheckCommand($runner),
            new GateExitCodesCommand($runner),
        ]);
    }
}
