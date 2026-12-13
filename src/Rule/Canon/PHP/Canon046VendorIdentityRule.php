<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Finder\Finder;

/**
 * Rejects active first-party tenant-identity aliases for the canonical Vendor identity.
 */
final class Canon046VendorIdentityRule extends GateAbstractCanonRule
{
    private const array FORBIDDEN = ['tenantId', 'tenant_id', 'TenantId', 'TenantIdentity'];

    public function id(): string
    {
        return 'canon.046.vendor_identity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $roots = [];
        foreach (['src', 'config'] as $relative) {
            $path = $context->targetPath.'/'.$relative;
            if (is_dir($path)) {
                $roots[] = $path;
            }
        }

        if ([] === $roots) {
            return $this->result('skipped', 'Target has no active PHP/config source roots.');
        }

        $finder = new Finder()->files()->in($roots)->name(['*.php', '*.yaml', '*.yml', '*.xml']);
        $hits = [];
        foreach ($finder as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if ('src/Rule/Canon/PHP/Canon046VendorIdentityRule.php' === $relative) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            foreach (self::FORBIDDEN as $token) {
                if (!str_contains($contents, $token)) {
                    continue;
                }

                $hits[] = sprintf('%s: active platform identity vocabulary contains %s; use canonical Vendor identity unless this is an evidenced independent/external tenant concept.', $relative, $token);
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Active first-party source uses canonical Vendor identity vocabulary.')
            : $this->result('failed', 'Non-canonical tenant identity vocabulary found in active first-party source.', array_values(array_unique($hits)));
    }
}
