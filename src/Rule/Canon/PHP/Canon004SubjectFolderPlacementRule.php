<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Provides the canon004 subject folder placement rule implementation used by the Gating runtime and rule execution flow.
 */
final class Canon004SubjectFolderPlacementRule extends GateAbstractCanonRule
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.004.subject_folder_placement';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $tokens = $this->profileList($context, 'subject_tokens');
        $prefix = $this->profileString($context, 'subject_prefix');
        if (null === $prefix && is_file($context->targetPath.'/composer.json')) {
            $composer = json_decode((string) file_get_contents($context->targetPath.'/composer.json'), true);
            $packageName = is_array($composer) ? ($composer['name'] ?? null) : null;
            if (is_string($packageName)) {
                $packageTokens = explode('/', $packageName, 2);
                if (2 === count($packageTokens) && '' !== trim($packageTokens[1])) {
                    $prefix = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $packageTokens[1])));
                }
            }
        }
        if (null !== $prefix) {
            $tokens[] = $prefix;
        }
        $tokens = array_values(array_unique($tokens));
        $hits = [];
        foreach ($this->phpFiles($context) as $file) {
            $parts = explode('/', $this->relative($context, $file->getPathname()));
            foreach (array_slice($parts, 1, -1) as $directory) {
                if (in_array(strtolower($directory), ['operation', 'operations'], true)) {
                    $hits[] = implode('/', $parts).' contains prohibited Operation/Operations directory '.$directory.'.';
                }
            }
            if ('Entity' === ($parts[1] ?? null)) {
                if (count($parts) > 4) {
                    $hits[] = implode('/', $parts).' exceeds the canonical Entity/<DomainToken>/<EntityClass> depth.';
                }
                if (!str_ends_with((string) end($parts), 'Entity.php')) {
                    $hits[] = implode('/', $parts).' must use the Entity suffix for its terminal persistence class.';
                }
            }
            foreach ($tokens as $token) {
                if ($token === ($parts[1] ?? null) && count($parts) > 2) {
                    $hits[] = implode('/', $parts).' places subject '.$token.' before the technical role.';
                }
            }
        }

        if ([] === $tokens && [] === $hits) {
            return $this->result('skipped', 'No subject identity could be derived from profile or Composer package identity; Entity depth is canonical.');
        }

        return [] === $hits ? $this->result('passed', 'Subject folder placement is canonical.') : $this->result('failed', 'Subject-first folders, prohibited Operation directories or non-canonical Entity paths found.', array_values(array_unique($hits)));
    }
}
