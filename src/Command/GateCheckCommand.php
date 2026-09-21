<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Command;

use App\Gating\Runner\GateRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provides the check command implementation used by the Gating runtime and rule execution flow.
 */
final class GateCheckCommand extends GateAbstractGatingCommand
{
    /**
     * Initializes the collaborators and immutable state required by this Gating component.
     */
    public function __construct(private readonly GateRunner $runner)
    {
        parent::__construct('check');
        $this->setAliases(['scan', 'report', 'inventory']);
    }

    /**
     * Executes the configure responsibility defined by this Gating component.
     */
    protected function configure(): void
    {
        $this->setDescription('Run read-only platform rules.');
        $this->addCheckOptions();
    }

    /**
     * Executes the execute responsibility defined by this Gating component.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runCheck($input, $output, $this->resolveInvokedName($input, 'check'));
    }
}
