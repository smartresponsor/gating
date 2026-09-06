<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon015NoToolingArchitectureLeakRule extends AbstractCanonRule
{
    private const array TOOL_ROOTS = ['tool', 'tools', 'script', 'scripts'];

    public function id(): string
    {
        return 'canon.015.no_tooling_architecture_leak';
    }

    public function check(RuleContext $context): RuleResult
    {
        $hits = [];
        foreach (self::TOOL_ROOTS as $root) {
            $path = $context->targetPath.DIRECTORY_SEPARATOR.$root;
            if (!is_dir($path)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || 'php' !== $file->getExtension()) {
                    continue;
                }

                $contents = (string) file_get_contents($file->getPathname());
                if (1 === preg_match('/^namespace\s+[^;]+;/m', $contents) && 1 === preg_match('/\b(?:class|interface|trait|enum)\s+\w+/', $contents)) {
                    $hits[] = $this->relative($context, $file->getPathname()).' declares a reusable namespaced PHP type in tooling.';
                }
            }
        }

        return [] === $hits
            ? $this->result('passed', 'No shadow runtime type tree was detected under tooling roots.')
            : $this->result('warning', 'Namespaced reusable types under tooling roots require architecture review.', $hits, 'warning');
    }
}
