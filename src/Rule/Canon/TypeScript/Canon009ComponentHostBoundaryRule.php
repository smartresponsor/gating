<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Parser\GateEcmaScriptParser;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Independently checks explicit TypeScript private Host module references.
 */
final class Canon009ComponentHostBoundaryRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.009.typescript.component_host_boundary';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $prefixes = $context->profile['component']['typescript_host_modules'] ?? [];
        if ([] === $prefixes) {
            return $this->result('skipped', 'No typescript_host_modules declared in profile.');
        }
        if (!is_array($prefixes) || !array_is_list($prefixes) || !array_all($prefixes, static fn (mixed $prefix): bool => is_string($prefix) && 1 === preg_match('~^(?:@[^/\\s]+/)?[A-Za-z0-9_][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_][A-Za-z0-9_.-]*)*$~D', $prefix))) {
            return $this->result('failed', 'Invalid typescript_host_modules profile vocabulary.');
        }

        try {
            $evidence = new GateEcmaScriptParser()->scan(
                $context->targetPath,
                $context->profile['component']['typescript_source_roots'] ?? null,
                ['ts', 'tsx', 'mts', 'cts'],
                __DIR__.'/canon009_component_host_boundary.cjs',
                [json_encode($prefixes, JSON_THROW_ON_ERROR)],
            );
        } catch (\RuntimeException|\JsonException $error) {
            return $this->result('failed', 'TypeScript Host-boundary evidence could not be established.', [$error->getMessage()]);
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Private Host implementation imports found.', [...$evidence['hard'], ...$evidence['semantic']]);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Possible dynamic Host implementation dependencies require review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', 'No known private Host module imports in selected TypeScript source.');
    }
}
