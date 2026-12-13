<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon054DoctrinePhysicalIdentifierNamingRule extends GateAbstractCanonRule
{
    private const string UNDERSCORE_STRATEGY = 'doctrine.orm.naming_strategy.underscore_number_aware';

    public function id(): string
    {
        return 'canon.054.doctrine_physical_identifier_naming';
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

        if (!$this->hasDoctrineOrm($composer)) {
            return $this->result('skipped', 'Target does not own Doctrine ORM persistence.');
        }

        $hits = $this->doctrineConfigurationHits($context);
        ['hits' => $phpHits, 'objectIdentityConsumer' => $objectIdentityConsumer] = $this->phpMetadataHits($context);
        array_push($hits, ...$phpHits);

        if ($objectIdentityConsumer) {
            array_push($hits, ...$this->objectingRegistrationHits($context));
        }

        array_push($hits, ...$this->xmlMetadataHits($context));

        return [] === $hits
            ? $this->result('passed', 'Doctrine current metadata uses canonical lower_snake_case physical identifiers.')
            : $this->result('failed', 'Non-canonical Doctrine physical identifiers found.', array_values(array_unique($hits)));
    }

    /** @param array<string, mixed> $composer */
    private function hasDoctrineOrm(array $composer): bool
    {
        $require = is_array($composer['require'] ?? null) ? $composer['require'] : [];

        return array_key_exists('doctrine/orm', $require) || array_key_exists('doctrine/doctrine-bundle', $require);
    }

    /** @return list<string> */
    private function doctrineConfigurationHits(GateRuleContext $context): array
    {
        $doctrineConfig = $context->targetPath.'/config/packages/doctrine.yaml';
        if (!is_file($context->targetPath.'/bin/console') || !is_file($doctrineConfig)) {
            return [];
        }

        $config = (string) file_get_contents($doctrineConfig);
        if (!str_contains($config, 'mappings:') || str_contains($config, self::UNDERSCORE_STRATEGY)) {
            return [];
        }

        return ['config/packages/doctrine.yaml: standalone ORM mappings must use '.self::UNDERSCORE_STRATEGY.'.'];
    }

    /**
     * @return array{hits: list<string>, objectIdentityConsumer: bool}
     */
    private function phpMetadataHits(GateRuleContext $context): array
    {
        $hits = [];
        $objectIdentityConsumer = false;
        foreach ($this->phpFiles($context) as $file) {
            $contents = (string) file_get_contents($file->getPathname());
            $relative = $this->relative($context, $file->getPathname());
            $objectIdentityConsumer = $objectIdentityConsumer || $this->usesObjectingIdentity($contents);
            array_push($hits, ...$this->attributeIdentifierHits($relative, $contents));

            if (1 === preg_match('/#\\[ORM\\\\(?:Column|JoinColumn)\\s*\\([^]]*?\\bunique\\s*:\\s*true\\b/s', $contents)) {
                $hits[] = sprintf(
                    '%s: implicit Doctrine unique:true delegates the physical unique-constraint name; use an explicitly named constraint or owner metadata policy.',
                    $relative,
                );
            }
        }

        return ['hits' => $hits, 'objectIdentityConsumer' => $objectIdentityConsumer];
    }

    private function usesObjectingIdentity(string $contents): bool
    {
        return str_contains($contents, 'ObjectIdentityEmbeddableTrait')
            || str_contains($contents, 'ObjectIdentifiedInterface');
    }

    /** @return list<string> */
    private function attributeIdentifierHits(string $relative, string $contents): array
    {
        $hits = [];
        preg_match_all(
            '/#\\[ORM\\\\(Table|Column|JoinColumn|JoinTable|Index|UniqueConstraint)\\s*\\([^]]*?\\bname\\s*:\\s*[\'"]([^\'"]+)[\'"]/s',
            $contents,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            $this->inspectIdentifier($hits, $relative, (string) $match[1], (string) $match[2]);
        }

        return $hits;
    }

    /** @return list<string> */
    private function objectingRegistrationHits(GateRuleContext $context): array
    {
        return [
            ...$this->bundleRegistrationHits($context),
            ...$this->customKernelRegistrationHits($context),
        ];
    }

    /** @return list<string> */
    private function bundleRegistrationHits(GateRuleContext $context): array
    {
        $bundlesPath = $context->targetPath.'/config/bundles.php';
        if (!is_file($bundlesPath)) {
            return [];
        }

        $bundles = (string) file_get_contents($bundlesPath);
        $registered = str_contains($bundles, 'App\\Objecting\\ObjectBundle::class')
            || str_contains($bundles, "'App\\Objecting\\ObjectBundle'")
            || str_contains($bundles, '"App\\Objecting\\ObjectBundle"');

        return $registered
            ? []
            : ['config/bundles.php: standalone Objecting identity consumers must register App\\Objecting\\ObjectBundle so owner Doctrine metadata policy is active.'];
    }

    /** @return list<string> */
    private function customKernelRegistrationHits(GateRuleContext $context): array
    {
        $hits = [];
        foreach ($this->customKernelFiles($context) as $path) {
            $contents = (string) file_get_contents($path);
            if (!str_contains($contents, 'registerBundles')
                || !preg_match('/new\\s+[A-Za-z_\\\\][A-Za-z0-9_\\\\]*Bundle\\s*\\(/', $contents)
                || str_contains($contents, 'ObjectBundle')
            ) {
                continue;
            }

            $hits[] = sprintf(
                '%s: custom registerBundles() bypasses config/bundles.php and must register App\\Objecting\\ObjectBundle for Objecting identity metadata policy.',
                $this->relative($context, $path),
            );
        }

        return $hits;
    }

    /** @return list<string> */
    private function xmlMetadataHits(GateRuleContext $context): array
    {
        $hits = [];
        foreach ($this->xmlMappingFiles($context) as $path) {
            $contents = (string) file_get_contents($path);
            $relative = $this->relative($context, $path);
            array_push($hits, ...$this->xmlIdentifierHits($relative, $contents));

            if (1 === preg_match('/<(?:field|join-column)\\b[^>]*\\bunique=[\'"]true[\'"]/i', $contents)) {
                $hits[] = sprintf(
                    '%s: implicit Doctrine XML unique=true delegates the physical unique-constraint name; use an explicitly named constraint or owner metadata policy.',
                    $relative,
                );
            }
        }

        return $hits;
    }

    /** @return list<string> */
    private function xmlIdentifierHits(string $relative, string $contents): array
    {
        $hits = [];
        foreach ([
            'Table' => '/<entity\\b[^>]*\\btable=[\'"]([^\'"]+)[\'"]/i',
            'Column' => '/<field\\b[^>]*\\bcolumn=[\'"]([^\'"]+)[\'"]/i',
            'JoinColumn' => '/<join-column\\b[^>]*\\bname=[\'"]([^\'"]+)[\'"]/i',
            'Index' => '/<index\\b[^>]*\\bname=[\'"]([^\'"]+)[\'"]/i',
            'UniqueConstraint' => '/<unique-constraint\\b[^>]*\\bname=[\'"]([^\'"]+)[\'"]/i',
        ] as $kind => $pattern) {
            preg_match_all($pattern, $contents, $matches);
            foreach ($matches[1] as $name) {
                $this->inspectIdentifier($hits, $relative, $kind, (string) $name);
            }
        }

        return $hits;
    }

    /** @param list<string> $hits */
    private function inspectIdentifier(array &$hits, string $relative, string $kind, string $name): void
    {
        if ('Table' === $kind && str_starts_with(strtolower($name), 'sr_')) {
            $hits[] = sprintf('%s: Doctrine table "%s" uses prohibited historical sr_ ownership prefix.', $relative, $name);
        }

        if (1 !== preg_match('/^[a-z][a-z0-9]*(?:_[a-z0-9]+)*$/', $name)) {
            $hits[] = sprintf('%s: Doctrine %s physical identifier "%s" must be lower_snake_case.', $relative, $kind, $name);
        }
    }

    /** @return list<string> */
    private function customKernelFiles(GateRuleContext $context): array
    {
        $paths = [];
        foreach (['src', 'tests'] as $rootName) {
            $root = $context->targetPath.DIRECTORY_SEPARATOR.$rootName;
            if (!is_dir($root)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                    continue;
                }

                if (str_ends_with($file->getFilename(), 'Kernel.php')) {
                    $paths[] = $file->getPathname();
                }
            }
        }

        return $paths;
    }

    /** @return list<string> */
    private function xmlMappingFiles(GateRuleContext $context): array
    {
        $src = $context->targetPath.DIRECTORY_SEPARATOR.'src';
        if (!is_dir($src)) {
            return [];
        }

        $paths = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && 'xml' === strtolower($file->getExtension())) {
                $paths[] = $file->getPathname();
            }
        }

        return $paths;
    }
}
