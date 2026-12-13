<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Provides the canon022 standalone application dependency baseline rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon022StandaloneApplicationDependencyBaselineRule extends GateAbstractCanonRule
{
    /**
     * Enveloping is intentionally absent: it is an optional Host-composition capability,
     * not a mandatory dependency of standalone consumer applications.
     */
    private const array REQUIRED = [
        'cruding/crud',
        'collectioning/collection',
        'tabling/table',
        'viewing/view',
        'interfacing/interface',
        'objecting/object',
        'failing/failure',
        'easycorp/easyadmin-bundle',
    ];

    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.022.standalone_application_dependency_baseline';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        if (!is_file($context->targetPath.'/bin/console') || !is_file($context->targetPath.'/config/bundles.php')) {
            return $this->result('skipped', 'Target does not expose both bin/console and config/bundles.php standalone Symfony boot surfaces.');
        }

        $composerPath = $context->targetPath.'/composer.json';
        $composer = is_file($composerPath) ? json_decode((string) file_get_contents($composerPath), true) : null;
        if (!is_array($composer)) {
            return $this->result('failed', 'Standalone Symfony application has no valid composer.json.');
        }

        if ('enveloping/envelope' === ($composer['name'] ?? null)) {
            return $this->result('skipped', 'Enveloping is an optional cross-cutting foundation and is exempt from the mandatory standalone application dependency baseline.');
        }

        $composerName = is_string($composer['name'] ?? null) ? $composer['name'] : null;
        $requiredPackages = array_values(array_filter(
            self::REQUIRED,
            static fn (string $package): bool => $package !== $composerName,
        ));

        $require = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        $missing = [];
        foreach ($requiredPackages as $package) {
            if (!array_key_exists($package, $require)) {
                $missing[] = 'composer.json:require is missing direct runtime dependency '.$package;
            }
        }

        $prodPath = $context->targetPath.'/composer.prod.json';
        $production = is_file($prodPath) ? json_decode((string) file_get_contents($prodPath), true) : null;
        if (!is_array($production)) {
            $missing[] = 'composer.prod.json must be present and valid for the standalone runtime baseline.';
        } else {
            $productionRequire = is_array($production['require'] ?? null) ? $production['require'] : [];
            foreach ($requiredPackages as $package) {
                if (!array_key_exists($package, $productionRequire)) {
                    $missing[] = 'composer.prod.json:require is missing direct runtime dependency '.$package;
                }
            }
        }

        $bundles = (string) file_get_contents($context->targetPath.'/config/bundles.php');
        if (!str_contains($bundles, 'App\\Failing\\FailingBundle::class')
            && !str_contains($bundles, "'App\\Failing\\FailingBundle'")
            && !str_contains($bundles, '"App\\Failing\\FailingBundle"')) {
            $missing[] = 'config/bundles.php must register App\\Failing\\FailingBundle for the mandatory failure runtime.';
        }

        return [] === $missing
            ? $this->result('passed', 'Standalone Symfony application declares and activates the complete platform dependency baseline.')
            : $this->result('failed', 'Standalone Symfony application dependency baseline is incomplete.', $missing);
    }
}
