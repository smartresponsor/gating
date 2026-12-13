<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Route\GateRouteDiscovery;

/**
 * Enforces canonical placement of version tokens in external API route paths.
 */
final class Canon057ExternalApiVersionPrefixRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.057.external_api_version_prefix';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $routes = new GateRouteDiscovery()->discover($context->targetPath);
        if ([] === $routes) {
            return $this->result('skipped', 'No Symfony route paths were discovered.');
        }

        $checked = 0;
        $hits = [];
        foreach ($routes as $route) {
            $path = $route['path'];
            if (!$this->isApiPath($path)) {
                continue;
            }

            $segments = $this->segments($path);
            $versionIndexes = [];
            foreach ($segments as $index => $segment) {
                if ($this->isVersionLike($segment)) {
                    $versionIndexes[] = $index;
                }
            }
            if ([] === $versionIndexes) {
                continue;
            }

            ++$checked;
            foreach ($versionIndexes as $index) {
                $segment = $segments[$index];
                if (1 !== $index) {
                    $hits[] = sprintf(
                        '%s places API version token %s at segment %d; versioned API routes must use /api/vN/... [%s in %s]',
                        $path,
                        $segment,
                        $index + 1,
                        $route['name'],
                        $route['source'],
                    );
                    continue;
                }

                if (1 !== preg_match('/^v[1-9][0-9]?$/', $segment)) {
                    $hits[] = sprintf(
                        '%s uses non-canonical API version token %s; expected v1 through v99 without leading zeroes [%s in %s]',
                        $path,
                        $segment,
                        $route['name'],
                        $route['source'],
                    );
                }
            }
        }

        if (0 === $checked) {
            return $this->result('skipped', 'No versioned external API route paths were discovered.');
        }

        return [] === $hits
            ? $this->result('passed', sprintf('Versioned external API routes use /api/vN prefix placement (%d route(s)).', $checked))
            : $this->result('failed', 'Versioned external API routes must place vN immediately after /api.', array_values(array_unique($hits)));
    }

    private function isApiPath(string $path): bool
    {
        return str_starts_with($path, '/api/');
    }

    /** @return list<string> */
    private function segments(string $path): array
    {
        return array_values(array_filter(explode('/', trim($path, '/')), static fn (string $segment): bool => '' !== $segment));
    }

    private function isVersionLike(string $segment): bool
    {
        return 1 === preg_match('/^(?:v\d+|version\d+|\d+)$/i', $segment);
    }
}
