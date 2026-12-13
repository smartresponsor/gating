<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Prevents semantic drift between canonical and legacy OpenAPI profile path keys.
 *
 * Compatibility lifecycle: legacy aliases exist only to migrate consumers to canonical_openapi_path.
 * Removal condition: delete each alias after all supported profiles use the canonical key exclusively.
 */
final class Canon062OpenApiProfileCanonicalPathAliasRule extends GateAbstractCanonRule
{
    private const string CANONICAL_KEY = 'canonical_openapi_path';

    private const array LEGACY_KEYS = [
        'openapi_contract_path',
        'openapi_path',
        'api_openapi_path',
    ];

    public function id(): string
    {
        return 'canon.062.openapi_profile_canonical_path_alias';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $declared = [];
        foreach ([self::CANONICAL_KEY, ...self::LEGACY_KEYS] as $key) {
            $value = $this->profileString($context, $key);
            if (null === $value) {
                continue;
            }

            $declared[$key] = $this->normalizePath($value);
        }

        if ([] === $declared) {
            return $this->result('skipped', 'No OpenAPI profile path declaration was found.');
        }

        $uniquePaths = array_values(array_unique(array_values($declared)));
        if (count($uniquePaths) > 1) {
            $evidence = [];
            foreach ($declared as $key => $path) {
                $evidence[] = sprintf('%s=%s', $key, $path);
            }

            return $this->result(
                'failed',
                'OpenAPI profile path declarations drift: supported keys resolve to different paths.',
                $evidence,
            );
        }

        $legacyUsed = array_values(array_intersect(array_keys($declared), self::LEGACY_KEYS));
        if ([] !== $legacyUsed) {
            $evidence = [];
            foreach ($declared as $key => $path) {
                $evidence[] = sprintf('%s=%s', $key, $path);
            }

            $message = array_key_exists(self::CANONICAL_KEY, $declared)
                ? 'Legacy OpenAPI profile alias coexists with canonical_openapi_path; declarations agree but the alias should be removed.'
                : 'Legacy OpenAPI profile alias is used without canonical_openapi_path.';

            return $this->result('warning', $message, $evidence, 'warning');
        }

        return $this->result('passed', 'OpenAPI profile uses only canonical_openapi_path.');
    }

    private function normalizePath(string $path): string
    {
        return ltrim(str_replace('\\', '/', trim($path)), '/');
    }
}
