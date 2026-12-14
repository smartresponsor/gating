<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\JavaScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Checks JavaScript subject placement independently of any other stack.
 */
final class Canon004SubjectFolderPlacementRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.004.javascript.subject_folder_placement';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        try {
            $paths = new GateSourcePathInventory()->collect(
                $context->targetPath,
                $context->profile['component']['javascript_source_roots'] ?? null,
                ['js', 'jsx', 'mjs', 'cjs'],
            );
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'JavaScript subject placement evidence could not be established.', [$error->getMessage()]);
        }

        $tokens = $this->profileList($context, 'subject_tokens');
        $prefix = $this->profileString($context, 'subject_prefix');
        if (null !== $prefix) {
            $tokens[] = $prefix;
        }
        $tokens = array_map(static fn (string $token): string => strtolower(trim($token)), $tokens);
        $hits = [];
        foreach ($paths as $path) {
            foreach ($path['directories'] as $directory) {
                if (in_array(strtolower($directory), ['operation', 'operations'], true)) {
                    $hits[] = $path['path'].' contains prohibited Operation/Operations directory '.$directory.'.';
                }
            }
            $first = $path['firstDirectory'];
            if (null !== $first && in_array(strtolower($first), $tokens, true)) {
                $hits[] = $path['path'].' places subject '.$first.' before the technical role.';
            }
        }

        if ([] === $tokens && [] === $hits) {
            return $this->result('skipped', 'No subject vocabulary declared for JavaScript subject placement.');
        }

        return [] === $hits
            ? $this->result('passed', 'JavaScript subject folder placement is canonical.')
            : $this->result('failed', 'JavaScript subject-first folders or prohibited Operation directories found.', $hits);
    }
}
