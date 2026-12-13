<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/** Enforces canonical local runtime endpoint topology on deterministic owner surfaces. */
final class Canon068LocalRuntimeEndpointTopologyRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.068.local_runtime_endpoint_topology';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        return match ($this->runtimeRole($context->targetPath)) {
            'app-host' => $this->checkAppHost($context->targetPath),
            'mobiling' => $this->checkMobiling($context->targetPath),
            'console-mcp' => $this->checkConsoleMcp($context->targetPath),
            default => $this->result('skipped', 'Repository does not own a Canon068 local runtime endpoint surface.'),
        };
    }

    private function runtimeRole(string $root): ?string
    {
        $composer = json_decode((string) @file_get_contents($root.'/composer.json'), true);
        if (is_array($composer) && 'smartresponsing/app' === ($composer['name'] ?? null)) {
            return 'app-host';
        }

        return match (strtolower(basename(str_replace('\\', '/', $root)))) {
            'mobiling' => 'mobiling',
            'console-mcp' => 'console-mcp',
            default => null,
        };
    }

    private function checkAppHost(string $root): GateRuleResult
    {
        $violations = $this->requireTokens($root, [
            'config/packages/routing.yaml' => ['http://127.0.0.1:8000'],
            'playwright.config.ts' => ['http://127.0.0.1:8000'],
            'deploy/dev/up.ps1' => ['127.0.0.1:8000'],
        ]);

        return [] === $violations
            ? $this->result('passed', 'App local Host endpoint is canonically bound to 127.0.0.1:8000.')
            : $this->result('failed', 'App local Host endpoint topology has drifted from 127.0.0.1:8000.', $violations);
    }

    private function checkMobiling(string $root): GateRuleResult
    {
        $violations = $this->requireTokens($root, [
            'mobile-edge/contract/mobile-upstream-contract.json' => ['"mobileEdgePort": 8080'],
            'mobile-edge/src/env.ts' => ['8080'],
            'client/android/app/build.gradle.kts' => ['http://10.0.2.2:8080'],
            'client/ios/App/MobileClientRuntimeConfig.swift' => ['http://localhost:8080'],
        ]);

        return [] === $violations
            ? $this->result('passed', 'Mobiling preserves canonical Mobile Edge listener and client access aliases.')
            : $this->result('failed', 'Mobiling local endpoint topology has drifted from Canon068.', $violations);
    }

    private function checkConsoleMcp(string $root): GateRuleResult
    {
        $violations = $this->requireTokens($root, [
            'docs/runtime-port-authority.md' => ['3333', '3334', '9223', '9222'],
            'ops/ubuntu/config/console-mcp.env.example' => ['3333', '3334'],
            'ops/ubuntu/runbook/bootstrap.md' => ['127.0.0.1:3333', '127.0.0.1:3334', '127.0.0.1:9223'],
        ]);

        return [] === $violations
            ? $this->result('passed', 'Console MCP preserves shared Windows/Ubuntu transport and CDP endpoint authority.')
            : $this->result('failed', 'Console MCP local/control endpoint topology has drifted from Canon068.', $violations);
    }

    /**
     * @param array<string, list<string>> $requirements
     *
     * @return list<string>
     */
    private function requireTokens(string $root, array $requirements): array
    {
        $violations = [];
        foreach ($requirements as $relative => $tokens) {
            $path = $root.'/'.$relative;
            if (!is_file($path)) {
                $violations[] = sprintf('%s is missing.', $relative);
                continue;
            }

            $contents = (string) file_get_contents($path);
            foreach ($tokens as $token) {
                if (!str_contains($contents, $token)) {
                    $violations[] = sprintf('%s must contain canonical endpoint evidence %s.', $relative, $token);
                }
            }
        }

        return $violations;
    }
}
