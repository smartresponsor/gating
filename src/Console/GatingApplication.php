<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Console;

use Gating\Gate\Command\BaselineCommand;
use Gating\Gate\Command\CheckCommand;
use Gating\Gate\Command\DiscoverTargetsCommand;
use Gating\Gate\Command\ExitCodesCommand;
use Gating\Gate\Command\ExportPolicyCommand;
use Gating\Gate\Command\ListRulesCommand;
use Gating\Gate\Command\SelfCheckCommand;
use Gating\Gate\Service\GatingRunner;
use Gating\Gate\Service\PolicyExportService;
use Symfony\Component\Console\Application;

final class GatingApplication extends Application
{
    public function __construct(string $repoRoot)
    {
        parent::__construct('Gating Gate', '1.0.0');

        $runner = new GatingRunner($repoRoot);
        $exporter = new PolicyExportService();
        $this->addCommands([
            new CheckCommand($runner),
            new DiscoverTargetsCommand($runner),
            new BaselineCommand($runner),
            new ExportPolicyCommand($exporter, $runner),
            new ListRulesCommand($runner),
            new SelfCheckCommand($runner),
            new ExitCodesCommand($runner),
        ]);
    }
}
