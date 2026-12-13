<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\Common\Canon069MergedMasterBranchIntegrityRule;
use PHPUnit\Framework\TestCase;

final class Canon069MergedMasterBranchIntegrityRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon069-'.bin2hex(random_bytes(5));
        mkdir($this->root, 0777, true);
        $this->git('init', '-b', 'master');
        $this->git('config', 'core.hooksPath', '.git/fixture-hooks-disabled');
        $this->commit('initial');
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->root);
    }

    public function testSingleMasterBranchPasses(): void
    {
        self::assertSame('passed', $this->check()->status);
    }

    public function testUnmergedLocalBranchFailsEvenWhenWorktreeIsClean(): void
    {
        $this->git('checkout', '-b', 'feature');
        $this->commit('feature');
        $this->git('checkout', 'master');

        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertContains('refs/heads/feature', $result->evidence);
    }

    public function testMergedBranchNameDoesNotFail(): void
    {
        $this->git('checkout', '-b', 'feature');
        $this->commit('feature');
        $this->git('checkout', 'master');
        $this->git('merge', '--ff-only', 'feature');

        self::assertSame('passed', $this->check()->status);
    }

    public function testRemoteTrackingBranchNotInMasterFails(): void
    {
        $this->git('checkout', '-b', 'feature');
        $this->commit('feature');
        $this->git('update-ref', 'refs/remotes/origin/feature', 'HEAD');
        $this->git('checkout', 'master');
        $this->git('branch', '-D', 'feature');

        $result = $this->check();
        self::assertSame('failed', $result->status);
        self::assertContains('refs/remotes/origin/feature', $result->evidence);
    }

    public function testMissingMasterFails(): void
    {
        $this->git('branch', '-m', 'main');
        self::assertSame('failed', $this->check()->status);
    }

    private function check(): \App\Gating\Contract\GateRuleResult
    {
        return new Canon069MergedMasterBranchIntegrityRule()->check(new GateRuleContext($this->root));
    }

    private function commit(string $name): void
    {
        file_put_contents($this->root.'/'.$name.'.txt', $name);
        $this->git('add', '.');
        $this->git('-c', 'user.name=Gate Test', '-c', 'user.email=dev@smartresponsor.com', 'commit', '-m', $name);
    }

    private function git(string ...$args): void
    {
        $process = proc_open(
            ['git', '-C', $this->root, ...$args],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $out.' '.$err);
    }
}
