<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class CheckCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('check');
        $this->setAliases(['scan', 'report', 'inventory']);
    }

    protected function configure(): void
    {
        $this->setDescription('Run read-only platform rules.');
        $this->addCheckOptions();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runCheck($input, $output, $this->resolveInvokedName($input, 'check'));
    }
}
