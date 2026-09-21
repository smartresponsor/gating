<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Command;

use App\Gating\Runner\GateRunner;
use App\Gating\Service\GatePolicyExportService;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provides the export policy command implementation used by the Gating runtime and rule execution flow.
 */
final class GateExportPolicyCommand extends GateAbstractGatingCommand
{
    /**
     * Initializes the collaborators and immutable state required by this Gating component.
     */
    public function __construct(
        private readonly GatePolicyExportService $exporter,
        private readonly GateRunner $runner,
    ) {
        parent::__construct('export-policy');
    }

    /**
     * Executes the configure responsibility defined by this Gating component.
     */
    protected function configure(): void
    {
        $this->setDescription('Export the canonical versioned policy artifact.');
        $this->addOption('policy-root', null, InputOption::VALUE_REQUIRED, 'Explicit .gating policy root.', null);
        $this->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the artifact JSON to a file instead of stdout.', null);
        $this->addOption('pretty', null, InputOption::VALUE_NONE, 'Pretty-print JSON output.');
        $this->addOption('json', null, InputOption::VALUE_NONE, 'Emit JSON output.');
    }

    /**
     * Executes the execute responsibility defined by this Gating component.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runExportPolicy($input, $output, $this->exporter);
    }
}
