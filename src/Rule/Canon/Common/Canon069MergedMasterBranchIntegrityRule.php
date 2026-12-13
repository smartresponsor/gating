<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Enforces Canon069: every local/fetched remote branch tip must be reachable from master.
 */
final class Canon069MergedMasterBranchIntegrityRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.069.merged_master_branch_integrity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $master = $this->git($context->targetPath, ['rev-parse', '--verify', 'refs/heads/master^{commit}']);
        if (null === $master || 0 !== $master['code']) {
            return $this->result('failed', 'Canonical master branch is missing or Git is unavailable.');
        }

        $refs = $this->git($context->targetPath, [
            'for-each-ref', '--format=%(refname)', 'refs/heads', 'refs/remotes',
        ]);
        if (null === $refs || 0 !== $refs['code']) {
            return $this->result('failed', 'Cannot enumerate local and remote-tracking Git branches.');
        }

        $unmerged = [];
        $unverifiable = [];
        foreach (preg_split('/\r?\n/', trim($refs['out'])) ?: [] as $ref) {
            if ('' === $ref || 'refs/heads/master' === $ref || str_ends_with($ref, '/HEAD')) {
                continue;
            }

            $ancestor = $this->git($context->targetPath, [
                'merge-base', '--is-ancestor', $ref, 'refs/heads/master',
            ]);

            if (null === $ancestor || !in_array($ancestor['code'], [0, 1], true)) {
                $unverifiable[] = $ref;
                continue;
            }

            if (1 === $ancestor['code']) {
                $unmerged[] = $ref;
            }
        }

        if ([] !== $unverifiable) {
            return $this->result('failed', 'Git branch ancestry could not be verified.', $unverifiable);
        }

        if ([] !== $unmerged) {
            return $this->result('failed', 'Unmerged branches contain commits absent from master.', $unmerged);
        }

        return $this->result(
            'passed',
            'Every enumerated local and fetched remote branch tip is reachable from master (local snapshot only; remote refresh and final master quality are orchestration-owned).',
        );
    }

    /**
     * @param list<string> $arguments
     *
     * @return array{code:int,out:string}|null
     */
    private function git(string $directory, array $arguments): ?array
    {
        $process = @proc_open(
            ['git', '-C', $directory, ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            return null;
        }

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        return ['code' => proc_close($process), 'out' => false === $stdout ? '' : $stdout];
    }
}
