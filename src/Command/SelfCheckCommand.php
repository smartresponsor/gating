<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class SelfCheckCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('self-check');
    }

    protected function configure(): void
    {
        $this->setDescription('Run the local .gating policy surface against the component package.');
        $this->addSelfCheckOptions();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runSelfCheck($input, $output);
    }
}
