<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;

/** Enforces Canon069 against the local Git branch snapshot. */
final class Canon069MergedMasterBranchIntegrityRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.069.merged_master_branch_integrity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $root = realpath($context->targetPath);
        if (false === $root) {
            return $this->result('failed', 'Repository root is unavailable.');
        }

        [$masterOk, $master] = $this->git($root, ['rev-parse', '--verify', 'refs/heads/master^{commit}']);
        if (!$masterOk || '' === $master) {
            return $this->result('failed', 'Local master is missing or unreadable.');
        }

        [$refsOk, $refs] = $this->git($root, ['for-each-ref', '--format=%(refname)', 'refs/heads', 'refs/remotes']);
        if (!$refsOk) {
            return $this->result('failed', 'Git branch enumeration failed.');
        }

        $issues = [];
        foreach (array_filter(explode("\n", $refs)) as $ref) {
            if (str_ends_with($ref, '/HEAD')) {
                continue;
            }

            [$tipOk, $tip] = $this->git($root, ['rev-parse', '--verify', $ref.'^{commit}']);
            if (!$tipOk || '' === $tip) {
                $issues[] = $ref.': unreadable branch tip';
                continue;
            }

            [$merged] = $this->git($root, ['merge-base', '--is-ancestor', $tip, $master]);
            if (!$merged) {
                $issues[] = $ref.': unmerged tip or ancestry error '.$tip;
            }
        }

        return [] === $issues
            ? $this->result('passed', 'Local branch ancestry passes; remote freshness and final GREEN remain orchestration-owned.', ['master='.$master])
            : $this->result('failed', 'Unmerged or unreadable branch tips block Canon069.', $issues);
    }

    /**
     * @param list<string> $args
     * @return array{0: bool, 1: string}
     */
    private function git(string $root, array $args): array
    {
        $process = @proc_open(array_merge(['git', '-C', $root], $args), [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        if (!is_resource($process)) {
            return [false, ''];
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [0 === proc_close($process), trim(false === $output ? '' : $output)];
    }
}
