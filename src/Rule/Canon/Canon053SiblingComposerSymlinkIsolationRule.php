<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;

/**
 * Rejects non-canonical sibling Composer symlinks while preserving the minimal canonical exception contour.
 */
final class Canon053SiblingComposerSymlinkIsolationRule extends GateAbstractCanonRule
{
    private const array ALLOWED_SIBLINGS = [
        'gating',
        'cruding',
        'viewing',
        'interfacing',
        'collectioning',
        'objecting',
        'tabling',
        'runtime',
        'indexing',
        'discovering',
        'administering',
    ];

    public function id(): string
    {
        return 'canon.053.sibling_composer_symlink_isolation';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $composerPath = $context->targetPath.'/composer.json';
        if (!is_file($composerPath)) {
            return $this->result('skipped', 'Target has no composer.json.');
        }

        $composer = json_decode((string) file_get_contents($composerPath), true);
        if (!is_array($composer)) {
            return $this->result('failed', 'composer.json is invalid.');
        }

        $hits = [];
        foreach (($composer['repositories'] ?? []) as $repository) {
            if (!is_array($repository) || 'path' !== ($repository['type'] ?? null)) {
                continue;
            }

            if (true !== ($repository['options']['symlink'] ?? null)) {
                continue;
            }

            $url = $repository['url'] ?? null;
            if (!is_string($url)) {
                continue;
            }

            $normalized = rtrim(str_replace('\\', '/', trim($url)), '/');
            if (!str_starts_with($normalized, '../')) {
                continue;
            }

            $sibling = substr($normalized, 3);
            if (!str_contains($sibling, '/') && in_array(strtolower($sibling), self::ALLOWED_SIBLINGS, true)) {
                continue;
            }

            $hits[] = 'Forbidden sibling Composer symlink: '.$url.'. Only Gating, Cruding, Viewing, Interfacing, Collectioning, Objecting, Tabling, Runtime, Indexing, Discovering, and Administering are canonical exceptions.';
        }

        return [] === $hits
            ? $this->result('passed', 'No forbidden sibling Composer symlinks are declared.')
            : $this->result('failed', 'Forbidden sibling Composer symlinks found.', $hits);
    }
}
