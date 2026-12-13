<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

/**
 * Requires Nelmio API Doc Bundle only for repositories that own OpenAPI sources/config.
 */
final class Canon061OpenApiNelmioProducerDependencyRule extends GateAbstractCanonRule
{
    public function id(): string
    {
        return 'canon.061.openapi_nelmio_producer_dependency';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $indicators = $this->openApiOwnershipIndicators($context);
        if ([] === $indicators) {
            return $this->result('skipped', 'No OpenAPI ownership/configuration indicators were discovered.');
        }

        $composerPath = $context->targetPath.'/composer.json';
        $composer = is_file($composerPath) ? json_decode((string) file_get_contents($composerPath), true) : null;
        if (!is_array($composer)) {
            return $this->result('failed', 'OpenAPI-owning repository has no valid composer.json.', $indicators);
        }

        $require = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        if (!array_key_exists('nelmio/api-doc-bundle', $require)) {
            return $this->result('failed', 'OpenAPI-owning repository must declare direct runtime dependency nelmio/api-doc-bundle.', $indicators);
        }

        return $this->result('passed', 'OpenAPI-owning repository declares direct runtime dependency nelmio/api-doc-bundle.');
    }

    /** @return list<string> */
    private function openApiOwnershipIndicators(GateRuleContext $context): array
    {
        $indicators = [];
        foreach (['canonical_openapi_path', 'openapi_contract_path', 'openapi_path', 'api_openapi_path'] as $key) {
            $declared = $this->profileString($context, $key);
            if (null !== $declared) {
                $indicators[] = sprintf('profile:%s=%s', $key, ltrim(str_replace('\\', '/', $declared), '/'));
            }
        }

        $openApiRoot = $context->targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openapi';
        if (is_dir($openApiRoot)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($openApiRoot, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                    continue;
                }

                $extension = strtolower($file->getExtension());
                $basename = strtolower($file->getBasename());
                if (in_array($extension, ['yaml', 'yml', 'json'], true) && str_contains($basename, 'openapi')) {
                    $indicators[] = 'file:'.$this->relative($context, $file->getPathname());
                }
            }
        }

        sort($indicators);

        return array_values(array_unique($indicators));
    }
}
