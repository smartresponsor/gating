<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class DiscoverTargetsCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('discover-targets');
        $this->setAliases(['targets', 'target:list']);
    }

    protected function configure(): void
    {
        $this->setDescription('Discover candidate component roots under a workspace.');
        $this->addDiscoveryOptions();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runDiscoverTargets($input, $output);
    }
}
