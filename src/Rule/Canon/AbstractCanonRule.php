<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleInterface;
use Gating\Gate\Contract\RuleResult;

abstract class AbstractCanonRule implements RuleInterface
{
    /** @return list<\SplFileInfo> */
    final protected function phpFiles(RuleContext $context): array
    {
        $src = $context->targetPath.DIRECTORY_SEPARATOR.'src';
        if (!is_dir($src)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && 'php' === $file->getExtension()) {
                $files[] = $file;
            }
        }

        return $files;
    }

    final protected function relative(RuleContext $context, string $path): string
    {
        return ltrim(str_replace('\\', '/', substr($path, strlen($context->targetPath))), '/');
    }

    final protected function declaration(string $contents): ?string
    {
        return 1 === preg_match('/\b(?:class|interface|enum|trait)\s+([A-Za-z_][A-Za-z0-9_]*)\b/', $contents, $m) ? $m[1] : null;
    }

    final protected function namespace(string $contents): ?string
    {
        return 1 === preg_match('/^namespace\s+([^;]+);/m', $contents, $m) ? trim($m[1]) : null;
    }

    final protected function profileString(RuleContext $context, string $key): ?string
    {
        $value = $context->profile['component'][$key] ?? $context->profile[$key] ?? null;

        return is_string($value) && '' !== trim($value) ? trim($value) : null;
    }

    /** @return list<string> */
    final protected function profileList(RuleContext $context, string $key): array
    {
        $value = $context->profile['component'][$key] ?? $context->profile[$key] ?? [];
        if (is_string($value) && '' !== trim($value)) {
            return [trim($value)];
        }

        return is_array($value) ? array_values(array_filter($value, static fn (mixed $item): bool => is_string($item) && '' !== trim($item))) : [];
    }

    /** @param list<string> $evidence */
    final protected function result(string $status, string $message, array $evidence = [], string $severity = 'error'): RuleResult
    {
        return new RuleResult($this->id(), $status, $message, $evidence, $severity);
    }
}
