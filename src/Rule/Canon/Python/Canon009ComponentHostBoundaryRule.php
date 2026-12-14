<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Process\Process;

/**
 * Independently checks explicit Python private Host module references.
 */
final class Canon009ComponentHostBoundaryRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.009.python.component_host_boundary';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $prefixes = $context->profile['component']['python_host_modules'] ?? [];
        if ([] === $prefixes) {
            return $this->result('skipped', 'No python_host_modules declared in profile.');
        }
        if (!is_array($prefixes) || !array_is_list($prefixes) || !array_all($prefixes, static fn (mixed $prefix): bool => is_string($prefix) && 1 === preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)*$/D', $prefix))) {
            return $this->result('failed', 'Invalid python_host_modules profile vocabulary.');
        }

        $roots = $context->profile['component']['python_source_roots'] ?? null;
        if (!is_array($roots) || !array_is_list($roots) || [] === $roots
            || !array_all($roots, static fn (mixed $root): bool => is_string($root) && '' !== trim($root))) {
            return $this->result('failed', 'Python evidence requires a non-empty list of component.python_source_roots.');
        }

        try {
            $process = new Process([
                'Windows' === PHP_OS_FAMILY ? 'python' : 'python3',
                '-I',
                __DIR__.'/canon009_component_host_boundary.py',
                $context->targetPath,
                json_encode($roots, JSON_THROW_ON_ERROR),
                json_encode($prefixes, JSON_THROW_ON_ERROR),
            ]);
            $process->setTimeout(30);
            $process->mustRun();
            $evidence = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\RuntimeException|\JsonException $error) {
            return $this->result('failed', 'Python evidence could not be established.', [$error::class]);
        }

        if (is_array($evidence) && is_string($evidence['error'] ?? null)) {
            return $this->result('failed', 'Python evidence could not be established.', [$evidence['error']]);
        }

        if (!is_array($evidence) || !is_int($evidence['files'] ?? null) || $evidence['files'] < 1
            || !$this->isStringList($evidence['hard'] ?? null)
            || !$this->isStringList($evidence['semantic'] ?? null)) {
            return $this->result('failed', 'Python evidence output is invalid or empty.');
        }

        if ([] !== $evidence['hard']) {
            return $this->result('failed', 'Private Host implementation imports found.', $evidence['hard']);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Possible dynamic Host implementation dependencies require review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', sprintf('No known private Host module imports in %d declared Python source file(s).', $evidence['files']));
    }

    /** @phpstan-assert-if-true list<string> $value */
    private function isStringList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, static fn (mixed $item): bool => is_string($item));
    }
}
