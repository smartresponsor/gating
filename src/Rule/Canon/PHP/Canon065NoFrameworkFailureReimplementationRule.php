<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Prevents Failing from replacing Symfony/HTTP failure machinery.
 */
final class Canon065NoFrameworkFailureReimplementationRule extends GateAbstractCanonRule
{
    /** @var list<string> */
    private const array FORBIDDEN_DECLARATION_PATTERNS = [
        '/\\b(?:class|interface|trait|enum)\\s+\\w*HttpException\\b/',
        '/\\b(?:class|interface|trait|enum)\\s+HttpStatus\\b/',
        '/\\b(?:class|interface|trait|enum)\\s+\\w*EventDispatcher\\b/',
        '/\\b(?:class|interface|trait|enum)\\s+\\w*HttpKernel\\b/',
    ];

    public function id(): string
    {
        return 'canon.065.no_framework_failure_reimplementation';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $composer = json_decode((string) @file_get_contents($context->targetPath.'/composer.json'), true);
        if (!is_array($composer) || 'failing/failure' !== ($composer['name'] ?? null)) {
            return $this->result('skipped', 'Repository is not the failing/failure contract owner.');
        }

        $hits = [];
        $src = $context->targetPath.'/src';
        if (is_dir($src)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || 'php' !== strtolower($file->getExtension())) {
                    continue;
                }

                $contents = (string) file_get_contents($file->getPathname());
                foreach (self::FORBIDDEN_DECLARATION_PATTERNS as $pattern) {
                    if (1 === preg_match($pattern, $contents)) {
                        $hits[] = sprintf('%s declares framework-replacement type matching %s', $this->relative($context, $file->getPathname()), $pattern);
                    }
                }
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Failing integrates framework/protocol machinery without known replacement declarations.')
            : $this->result('failed', 'Failing reimplements framework-owned error machinery.', $hits);
    }
}
