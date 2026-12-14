<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\TypeScript;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use App\Gating\Rule\Canon\GateSourcePathInventory;

/**
 * Independently checks TypeScript source roots for competing architecture layers.
 */
final class Canon019NoAlternativeLayerTaxonomyRule extends GateAbstractCanonRule
{
    private const array FORBIDDEN = ['domain', 'domains', 'application', 'applications', 'infrastructure', 'infrastructures', 'port', 'ports', 'adapter', 'adapters', 'adaptor', 'adaptors'];

    public function id(): string
    {
        return 'canon.019.typescript.no_alternative_layer_taxonomy';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $roots = $context->profile['component']['typescript_source_roots'] ?? null;
        if (!is_array($roots) || !array_is_list($roots) || [] === $roots
            || !array_all($roots, static fn (mixed $root): bool => is_string($root))) {
            return $this->result('failed', 'TypeScript evidence requires explicit production source roots.');
        }

        $hits = [];
        try {
            new GateSourcePathInventory()->collect($context->targetPath, $roots, ['ts', 'tsx', 'mts', 'cts']);
            foreach ($roots as $root) {
                foreach (new \FilesystemIterator($context->targetPath.'/'.$root, \FilesystemIterator::SKIP_DOTS) as $entry) {
                    if ($entry->isDir() && in_array(strtolower($entry->getFilename()), self::FORBIDDEN, true)) {
                        $hits[] = $root.'/'.$entry->getFilename().'/ is a competing architecture layer root.';
                    }
                }
            }
        } catch (\RuntimeException $error) {
            return $this->result('failed', 'TypeScript layer taxonomy evidence could not be established.', [$error->getMessage()]);
        }

        sort($hits);

        return [] === $hits
            ? $this->result('passed', 'No competing TypeScript architecture layer roots found.')
            : $this->result('failed', 'Alternative layer taxonomy is not canonical for TypeScript components.', $hits);
    }
}
