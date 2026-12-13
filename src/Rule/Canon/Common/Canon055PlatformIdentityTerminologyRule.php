<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Enforces the platform/consumer identity boundary in current human-facing documentation.
 */
final class Canon055PlatformIdentityTerminologyRule extends GateAbstractCanonRule
{
    private const string ALIAS_PATTERN = '/\\bSmart\\s*(?:Responder|Responsor)\\b/i';

    /** @var list<string> */
    private const array EXCLUDED_ROOTS = [
        '.git',
        '.idea',
        '.gating',
        'node_modules',
        'public/build',
        'public/bundles',
        'var',
        'vendor',
    ];

    /** @var list<string> */
    private const array DOCUMENT_EXTENSIONS = ['md', 'adoc', 'rst'];

    public function id(): string
    {
        return 'canon.055.platform_identity_terminology';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $hits = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($context->targetPath, \FilesystemIterator::SKIP_DOTS),
                fn (\SplFileInfo $entry): bool => !$entry->isDir()
                    || !$this->isExcludedRoot($this->relative($context, $entry->getPathname())),
            ),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (!in_array($extension, self::DOCUMENT_EXTENSIONS, true)) {
                continue;
            }

            $relative = $this->relative($context, $file->getPathname());
            if ($this->isExcludedDocumentationPath($relative)) {
                continue;
            }

            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES);
            if (false === $lines) {
                continue;
            }

            foreach ($lines as $index => $line) {
                // Canon055 allows machine locators; surrounding prose still fails.
                $humanText = preg_replace(
                    '~(?:https?://[^\s<>`]+|[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}|\bsmartresponsor/[A-Z0-9_.\-/]+|\b(?:[A-Z0-9\-]+\.)*smartresponsor\.[A-Z]{2,})~i',
                    '',
                    $line,
                ) ?? $line;
                if (1 !== preg_match(self::ALIAS_PATTERN, $humanText)) {
                    continue;
                }
                if ($this->hasExplicitConsumerContext($line)) {
                    continue;
                }

                $hits[] = sprintf(
                    '%s:%d consumer identity is used without explicit consumer/domain context: %s',
                    $relative,
                    $index + 1,
                    trim($line),
                );
            }
        }

        foreach (['composer.json', 'package.json', 'MANIFEST.json'] as $metadataFile) {
            $metadataPath = $context->targetPath.'/'.$metadataFile;
            if (!is_file($metadataPath)) {
                continue;
            }

            $metadata = json_decode((string) file_get_contents($metadataPath), true);
            if (!is_array($metadata)) {
                continue;
            }

            $this->collectHumanFacingMetadataHits($metadata, $metadataFile, '', $hits);
        }

        return [] === $hits
            ? $this->result('passed', 'No consumer identity is promoted to platform identity in current human-facing documentation.')
            : $this->result('failed', 'Consumer identity is used as platform/shared ecosystem identity.', array_values(array_unique($hits)));
    }

    /**
     * @param array<string|int, mixed> $metadata
     * @param list<string>             $hits
     */
    private function collectHumanFacingMetadataHits(array $metadata, string $file, string $path, array &$hits): void
    {
        foreach ($metadata as $key => $value) {
            $keyString = (string) $key;
            $currentPath = '' === $path ? $keyString : $path.'.'.$keyString;

            if (is_array($value)) {
                $this->collectHumanFacingMetadataHits($value, $file, $currentPath, $hits);
                continue;
            }

            if (!is_string($value) || !in_array(strtolower($keyString), ['description', 'summary', 'title'], true)) {
                continue;
            }

            if (1 === preg_match(self::ALIAS_PATTERN, $value) && !$this->hasExplicitConsumerContext($value)) {
                $hits[] = sprintf(
                    '%s:%s uses a consumer identity as human-facing platform/repository identity.',
                    $file,
                    $currentPath,
                );
            }
        }
    }

    private function hasExplicitConsumerContext(string $text): bool
    {
        return 1 === preg_match('/\\b(?:consumer|domain)\\b/i', $text);
    }

    private function isExcludedRoot(string $relative): bool
    {
        $normalized = str_replace('\\\\', '/', $relative);

        return array_any(self::EXCLUDED_ROOTS, fn (string $root): bool => $normalized === $root || str_starts_with($normalized, $root.'/'));
    }

    private function isExcludedDocumentationPath(string $relative): bool
    {
        if ($this->isExcludedRoot($relative)) {
            return true;
        }

        $basename = basename($relative);

        if ('Canon055PlatformIdentityTerminologyRule.md' === $basename) {
            return true;
        }

        if (in_array($basename, ['CHANGELOG.md', 'CMCP_CHANGELOG.md', 'CANONICAL_RULES_JOURNAL.md'], true)) {
            return true;
        }

        return 1 === preg_match('/^MIGRATION(?:\\.[^.]+)?\\.md$/i', $basename);
    }
}
