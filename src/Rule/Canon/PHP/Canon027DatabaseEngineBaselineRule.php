<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Provides the canon027 database engine baseline rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon027DatabaseEngineBaselineRule extends GateAbstractCanonRule
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.027.database_engine_baseline';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $files = array_merge(glob($context->targetPath.'/config/packages/*.yaml') ?: [], glob($context->targetPath.'/config/packages/*.yml') ?: []);
        if ([] === $files) {
            return $this->result('skipped', 'No package YAML configuration found.');
        }

        $text = '';
        foreach ($files as $file) {
            $text .= "\n".(string) file_get_contents($file);
        }
        if (!str_contains($text, 'doctrine:')) {
            return $this->result('skipped', 'No Doctrine configuration found.');
        }

        $hits = [];
        foreach (['pdo_mysql', 'pdo_oci', 'pdo_sqlsrv'] as $driver) {
            if (str_contains($text, $driver)) {
                $hits[] = 'Non-canonical relational driver found: '.$driver;
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Doctrine database engines are restricted to PostgreSQL and SQLite.')
            : $this->result('failed', 'Database engine baseline violations found.', $hits);
    }
}
