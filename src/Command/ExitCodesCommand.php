<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class ExitCodesCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('exit-codes');
    }

    protected function configure(): void
    {
        $this->setDescription('Show stable CI/command exit codes.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runExitCodes($input, $output);
    }
}
