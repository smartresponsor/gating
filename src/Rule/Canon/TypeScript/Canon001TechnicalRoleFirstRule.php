<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Checks TypeScript role-first source topology without reading source bodies.
 */
final class Canon001TechnicalRoleFirstRule extends GateAbstractCanonRule
{
    private const array ROLES = ['accessor', 'authenticator', 'builder', 'builder_interface', 'cache', 'calculator', 'calculator_interface', 'client', 'clock', 'codec', 'command', 'component', 'configurator', 'connection', 'console', 'context', 'contract', 'controller', 'decoder', 'discovery', 'dto', 'encoder', 'entity', 'enum', 'event', 'event_subscriber', 'exception', 'extractor', 'facade', 'factory', 'factory_interface', 'filter', 'filter_interface', 'form', 'formatter', 'generator', 'guard', 'handler', 'handler_interface', 'hook', 'inspector', 'inspector_interface', 'instantiator', 'inventory', 'invoker', 'kernel', 'labeler', 'layout', 'message', 'middleware', 'migration', 'model', 'normalizer', 'parser', 'policy', 'profile', 'projection', 'projection_interface', 'protocol', 'provider', 'provider_interface', 'reader', 'reader_interface', 'recorder', 'recorder_interface', 'reducer', 'registry', 'registry_interface', 'renderer', 'reporter', 'repository', 'repository_interface', 'resolver', 'resolver_interface', 'responder', 'responder_interface', 'router', 'rule', 'runner', 'scheduler', 'schema', 'scorer', 'selector', 'serializer', 'server', 'service', 'service_interface', 'snapshot', 'store', 'stringifier', 'target', 'task', 'transport', 'validator', 'validator_interface', 'value', 'value_object', 'value_object_interface', 'verifier', 'verifier_interface', 'view', 'voter', 'voter_interface', 'workflow', 'writer', 'writer_interface'];

    public function id(): string
    {
        return 'canon.001.typescript.technical_role_first';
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
            return $this->result('failed', 'TypeScript role topology evidence could not be established.', [$error->getMessage()]);
        }

        $hard = [];
        $semantic = [];
        foreach ($paths as $path) {
            $name = pathinfo($path['path'], PATHINFO_FILENAME);
            if (str_ends_with($name, '.d')) {
                $name = substr($name, 0, -2);
            }
            $module = $this->normalize($name);
            $directories = array_map($this->normalize(...), $path['directories']);
            if ([] === $directories && in_array($module, ['index', 'main'], true)) {
                continue;
            }

            $first = $directories[0] ?? $module;
            if ([] === $directories ? $this->hasLeadingRole($module) : in_array($first, self::ROLES, true)) {
                continue;
            }

            $later = array_slice($directories, 1);
            $hiddenRole = array_any($later, static fn (string $token): bool => in_array($token, self::ROLES, true))
                || $this->hasModuleRole($module);
            if ($hiddenRole) {
                $hard[] = $path['path'].' hides a known technical role after context '.$first.'.';
            } else {
                $semantic[] = $path['path'].' has an unrecognized first role token: '.$first.'.';
            }
        }

        if ([] !== $hard) {
            return $this->result('failed', 'Technical role must precede business context in TypeScript source paths.', [...$hard, ...$semantic]);
        }
        if ([] !== $semantic) {
            return $this->result('warning', 'Unknown TypeScript role or flat subject module requires architecture review.', $semantic, 'warning');
        }

        return $this->result('passed', 'Technical role is first in selected TypeScript source paths.');
    }

    private function normalize(string $name): string
    {
        $name = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $name) ?? $name;
        $name = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name) ?? $name;

        return strtolower(str_replace(['-', '.'], '_', $name));
    }

    private function hasLeadingRole(string $module): bool
    {
        return array_any(self::ROLES, static fn (string $role): bool => $module === $role || str_starts_with($module, $role.'_'));
    }

    private function hasModuleRole(string $module): bool
    {
        return $this->hasLeadingRole($module)
            || array_any(self::ROLES, static fn (string $role): bool => str_ends_with($module, '_'.$role));
    }
}
