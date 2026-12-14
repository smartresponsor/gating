<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Checks explicit TypeScript module role names without reading or executing source.
 */
final class Canon006OneDominantTechnicalRoleRule extends GateAbstractCanonRule
{
    private const array ROLES = ['builder', 'responder', 'policy', 'repository', 'service', 'controller', 'provider', 'factory', 'recorder', 'verifier', 'authenticator', 'codec', 'resolver', 'command', 'handler', 'validator', 'parser', 'renderer', 'reader', 'writer', 'serializer', 'client', 'server', 'facade', 'router', 'middleware', 'schema', 'entity', 'dto'];

    public function id(): string
    {
        return 'canon.006.typescript.dominant_technical_role';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $paths = new GateSourcePathInventory()->collect(
                $context->targetPath,
                $context->profile['component']['typescript_source_roots'] ?? null,
                ['ts', 'tsx', 'mts', 'cts'],
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'TypeScript role evidence could not be established.', [$error->getMessage()]);
        }

        $hard = [];
        $semantic = [];
        foreach ($paths as $path) {
            $name = pathinfo($path['path'], PATHINFO_FILENAME);
            if (str_ends_with($name, '.d')) {
                $name = substr($name, 0, -2);
            }
            $name = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $name) ?? $name;
            $name = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name) ?? $name;
            $tokens = preg_split('/[_.-]+/', strtolower($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ([] !== $tokens && in_array(end($tokens), self::ROLES, true)
                && array_any(array_slice($tokens, 0, -1), static fn (string $token): bool => !in_array($token, self::ROLES, true))) {
                $hard[] = $path['path'].' places role after context in module name; role must come first.';
                continue;
            }

            $roles = [];
            foreach ($tokens as $token) {
                if (!in_array($token, self::ROLES, true)) {
                    break;
                }
                $roles[] = $token;
            }
            if ([] === $roles) {
                continue;
            }

            $root = null === $path['firstDirectory'] ? null : strtolower($path['firstDirectory']);
            if (count(array_unique($roles)) > 1) {
                $semantic[] = $path['path'].' declares compound role tokens; review dominant responsibility.';
            } elseif (null !== $root && $roles[0] !== $root) {
                if (in_array($root, self::ROLES, true)) {
                    $hard[] = $path['path'].' declares role '.$roles[0].' under '.$root.'/.';
                } else {
                    $semantic[] = $path['path'].' declares role '.$roles[0].' under unrecognized role root '.$root.'/.';
                }
            }
        }

        if ([] !== $hard) {
            return $this->result('failed', 'Explicit TypeScript module role order or source role directory conflicts.', [...$hard, ...$semantic]);
        }
        if ([] !== $semantic) {
            return $this->result('warning', 'Compound or ambiguous TypeScript module role names require architecture review.', $semantic, 'warning');
        }

        return $this->result('passed', 'No known dominant-role conflicts in selected TypeScript module names.');
    }
}
