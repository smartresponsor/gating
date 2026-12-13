<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Process\Process;

/**
 * Collects Python exception-handler evidence for Canon011 on explicitly declared source roots.
 */
final class Canon011NoSilentFailureRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.011.python.no_silent_failure';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $roots = $context->profile['component']['python_source_roots'] ?? null;
        if (!is_array($roots) || !array_is_list($roots) || [] === $roots
            || !array_all($roots, static fn (mixed $root): bool => is_string($root) && '' !== trim($root))) {
            return $this->result('failed', 'Python evidence requires a non-empty list of component.python_source_roots.');
        }

        try {
            $process = new Process([
                'Windows' === PHP_OS_FAMILY ? 'python' : 'python3',
                '-I',
                __DIR__.'/canon011_no_silent_failure.py',
                $context->targetPath,
                json_encode($roots, JSON_THROW_ON_ERROR),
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
            return $this->result('failed', 'Mandatory failures must not be silently swallowed.', $evidence['hard']);
        }
        if ([] !== $evidence['semantic']) {
            return $this->result('warning', 'Potential silent fallback requires contract review.', $evidence['semantic'], 'warning');
        }

        return $this->result('passed', sprintf('No known silent-failure patterns were detected in %d declared Python source file(s).', $evidence['files']));
    }

    /** @phpstan-assert-if-true list<string> $value */
    private function isStringList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, static fn (mixed $item): bool => is_string($item));
    }
}
