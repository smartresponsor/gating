<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Rule\Profile;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleInterface;
use App\Gating\Contract\GateRuleResult;

/**
 * Provides the profile contract rule implementation used by the Gating runtime and rule execution flow.
 */
final class GateProfileContractRule implements GateRuleInterface
{
    /** @var list<string> */
    private const array REQUIRED_COMPONENT_KEYS = [
        'nameEntity',
        'namespace',
        'business_prefix',
        'database_prefix',
    ];

    /** @var list<string> */
    private const array KNOWN_RULE_IDS = [
        'profile.contract_validity',
        'structure.forbidden_architecture',
        'namespace.profile_match',
        'layer.typed_class_location',
        'mirror.service_interface',
        'composer.platform_constraint',
        'database.table_prefix',
        'route.owner_token',
        'route.owner_root',
        'route.path_segment_separation',
        'mutation.safety_firewall',
        'security.secret_leak',
        'release.evidence_manifest',
        'documentation.docblock_preservation',
        'inventory.component_surface',
    ];

    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'profile.contract_validity';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        if ([] === $context->profile) {
            return new GateRuleResult($this->id(), 'skipped', 'No profile was provided.');
        }

        $component = $context->profile['component'] ?? null;
        if (!is_array($component)) {
            return new GateRuleResult($this->id(), 'failed', 'Profile must contain a component section.');
        }

        $errors = [
            ...$this->componentScalarHits($component),
            ...$this->routeOwnerRootHits($component['route_owner_roots'] ?? []),
            ...$this->componentListHits($component),
            ...$this->enabledRuleHits($component['enabled_rules'] ?? []),
            ...$this->suppressionHits($context->profile['suppressions'] ?? []),
            ...$this->releaseHits($component['release'] ?? []),
        ];

        if ([] !== $errors) {
            return new GateRuleResult($this->id(), 'failed', 'Component profile contract errors were found.', $errors);
        }

        return new GateRuleResult($this->id(), 'passed', 'Component profile matches the Gating profile contract.');
    }

    /**
     * @param array<string, mixed> $component
     *
     * @return list<string>
     */
    private function componentScalarHits(array $component): array
    {
        $errors = [];
        foreach (self::REQUIRED_COMPONENT_KEYS as $key) {
            $value = $component[$key] ?? null;
            if (!is_string($value) || '' === trim($value)) {
                $errors[] = sprintf('component.%s must be a non-empty string.', $key);
            }
        }

        $databasePrefix = $component['database_prefix'] ?? null;
        if (is_string($databasePrefix) && '' !== $databasePrefix && !str_ends_with($databasePrefix, '_')) {
            $errors[] = 'component.database_prefix should end with an underscore.';
        }

        $namespace = $component['namespace'] ?? null;
        if (is_string($namespace) && '' !== $namespace && str_contains($namespace, '/')) {
            $errors[] = 'component.namespace must use PHP namespace separators, not path separators.';
        }

        $mutationMode = $component['mutation_mode'] ?? null;
        if (null !== $mutationMode && !in_array($mutationMode, ['forbidden', 'plan', 'explicit', 'guarded', 'allowed'], true)) {
            $errors[] = 'component.mutation_mode must be one of: forbidden, plan, explicit, guarded, allowed.';
        }

        return $errors;
    }

    /** @return list<string> */
    private function routeOwnerRootHits(mixed $routeOwnerRoots): array
    {
        if ([] !== $routeOwnerRoots && !is_array($routeOwnerRoots)) {
            return ['component.route_owner_roots must be a list.'];
        }
        $errors = [];
        foreach ($routeOwnerRoots as $root) {
            if (!is_string($root) || '' === trim($root)) {
                $errors[] = 'component.route_owner_roots must contain only non-empty strings.';
                continue;
            }
            if (str_contains($root, '/') || str_contains($root, '-') || str_contains($root, '{')) {
                $errors[] = sprintf('route owner root "%s" must be a plain singular token.', $root);
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $component
     *
     * @return list<string>
     */
    private function componentListHits(array $component): array
    {
        $errors = [];
        foreach (['route_excluded_paths', 'route_excluded_names', 'route_excluded_sources', 'inventory_excluded_paths'] as $listKey) {
            array_push($errors, ...$this->namedStringListHits('component.'.$listKey, $component[$listKey] ?? []));
        }

        return $errors;
    }

    /** @return list<string> */
    private function namedStringListHits(string $name, mixed $values): array
    {
        if ([] !== $values && !is_array($values)) {
            return [$name.' must be a list.'];
        }
        $errors = [];
        foreach ($values as $value) {
            if (!is_string($value) || '' === trim($value)) {
                $errors[] = $name.' must contain only non-empty strings.';
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function enabledRuleHits(mixed $enabledRules): array
    {
        if ([] !== $enabledRules && !is_array($enabledRules)) {
            return ['component.enabled_rules must be a list when present.'];
        }
        $known = array_fill_keys(self::KNOWN_RULE_IDS, true);
        $errors = [];
        foreach ($enabledRules as $ruleId) {
            if (!is_string($ruleId) || !isset($known[$ruleId])) {
                $errors[] = sprintf('component.enabled_rules contains unknown rule id: %s', is_scalar($ruleId) ? (string) $ruleId : gettype($ruleId));
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function suppressionHits(mixed $suppressions): array
    {
        if ([] !== $suppressions && !is_array($suppressions)) {
            return ['suppressions must be a map of rule id to evidence substring list.'];
        }
        $known = array_fill_keys(self::KNOWN_RULE_IDS, true);
        $errors = [];
        foreach ($suppressions as $ruleId => $patterns) {
            if (!is_string($ruleId) || !isset($known[$ruleId])) {
                $errors[] = sprintf('suppressions contains unknown rule id: %s', (string) $ruleId);
                continue;
            }
            if (!is_array($patterns)) {
                $errors[] = sprintf('suppressions.%s must be a list of evidence substrings.', $ruleId);
                continue;
            }
            foreach ($patterns as $pattern) {
                if (!is_string($pattern) || '' === trim($pattern)) {
                    $errors[] = sprintf('suppressions.%s must contain only non-empty strings.', $ruleId);
                }
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function releaseHits(mixed $release): array
    {
        if ([] !== $release && !is_array($release)) {
            return ['component.release must be a map when present.'];
        }
        if (!array_key_exists('evidence_required', $release)) {
            return [];
        }

        $value = $release['evidence_required'];

        return is_bool($value) || in_array($value, ['true', 'false', '1', '0'], true)
            ? []
            : ['component.release.evidence_required must be boolean-like.'];
    }
}
