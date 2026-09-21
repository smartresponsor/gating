<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Contract;

/**
 * Provides the severity implementation used by the Gating runtime and rule execution flow.
 */
enum GateSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';
}
