<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Command;

use App\Gating\Runner\GateRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provides the self check command implementation used by the Gating runtime and rule execution flow.
 */
final class GateSelfCheckCommand extends GateAbstractGatingCommand
{
    /**
     * Initializes the collaborators and immutable state required by this Gating component.
     */
    public function __construct(private readonly GateRunner $runner)
    {
        parent::__construct('self-check');
    }

    /**
     * Executes the configure responsibility defined by this Gating component.
     */
    protected function configure(): void
    {
        $this->setDescription('Run the local .gating policy surface against the component package.');
        $this->addSelfCheckOptions();
    }

    /**
     * Executes the execute responsibility defined by this Gating component.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runSelfCheck($input, $output);
    }
}
