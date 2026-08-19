<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class BaselineCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('baseline');
    }

    protected function configure(): void
    {
        $this->setDescription('Discover targets and produce a non-destructive baseline report.');
        $this->addBaselineOptions();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runBaseline($input, $output);
    }
}
