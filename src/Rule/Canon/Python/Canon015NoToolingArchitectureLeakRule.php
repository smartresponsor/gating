<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Python;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;
use Symfony\Component\Process\Process;

/**
 * Independently identifies reusable Python type candidates under tooling roots.
 */
final class Canon015NoToolingArchitectureLeakRule extends GateAbstractCanonRule
{
    private const array TOOL_ROOTS = ['tool', 'tools', 'script', 'scripts'];

    public function id(): string
    {
        return 'canon.015.python.no_tooling_architecture_leak';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $inventory = new GateSourcePathInventory();
            $roots = $inventory->existingRoots($context->targetPath, self::TOOL_ROOTS);
            $paths = $inventory->collect($context->targetPath, $roots, ['py'], true);
            if ([] === $paths) {
                return $this->result('passed', 'No Python source under tooling roots.');
            }
            if (count($paths) > 5000) {
                throw new \RuntimeException('Tooling source inventory exceeds evidence budget.');
            }
            $process = new Process([
                'Windows' === PHP_OS_FAMILY ? 'python' : 'python3',
                '-I',
                __DIR__.'/canon015_no_tooling_architecture_leak.py',
                $context->targetPath,
            ]);
            $process->setInput(json_encode(array_column($paths, 'path'), JSON_THROW_ON_ERROR));
            $process->setTimeout(30);
            $process->mustRun();
            $evidence = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\RuntimeException|\JsonException $error) {
            return $this->result('failed', 'Python tooling evidence could not be established.', [$error->getMessage()]);
        }

        if (is_array($evidence) && is_string($evidence['error'] ?? null)) {
            return $this->result('failed', 'Python tooling evidence could not be established.', [$evidence['error']]);
        }
        if (!is_array($evidence) || count($paths) !== ($evidence['files'] ?? null)
            || !$this->isStringList($evidence['semantic'] ?? null)) {
            return $this->result('failed', 'Python tooling evidence output is incomplete.');
        }

        return [] === $evidence['semantic']
            ? $this->result('passed', 'No known reusable Python type candidates under tooling roots.')
            : $this->result('warning', 'Reusable Python types under tooling roots require architecture review.', $evidence['semantic'], 'warning');
    }

    /** @phpstan-assert-if-true list<string> $value */
    private function isStringList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, static fn (mixed $item): bool => is_string($item));
    }
}
