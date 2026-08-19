<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Command;

use Gating\Gate\Service\GatingRunner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class ListRulesCommand extends AbstractGatingCommand
{
    public function __construct(private readonly GatingRunner $runner)
    {
        parent::__construct('list-rules');
    }

    protected function configure(): void
    {
        $this->setDescription('Show the registered rule catalog.');
        $this->addListRulesOptions();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->runner->runListRules($input, $output);
    }
}
