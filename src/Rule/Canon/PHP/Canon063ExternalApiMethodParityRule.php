<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Policy\Route\GateRoutePolicy;
use App\Gating\Rule\Canon\GateAbstractCanonRule;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Enforces bidirectional declared HTTP method parity between runtime external API routes and canonical OpenAPI operations.
 */
final class Canon063ExternalApiMethodParityRule extends GateAbstractCanonRule
{
    private const array OPENAPI_METHODS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace'];

    public function id(): string
    {
        return 'canon.063.external_api_method_parity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $runtime = $this->runtimeOperations($context);
        $openApi = $this->openApiOperations($context);

        if ([] !== $runtime['hard_violations']) {
            return $this->result(
                'failed',
                'External API runtime method inventory is not deterministic.',
                $runtime['hard_violations'],
            );
        }

        if ([] === $runtime['operations'] && [] === $openApi['operations'] && [] === $runtime['warnings']) {
            return $this->result('skipped', 'No deterministic external API operations were discovered.');
        }

        if ([] !== $runtime['operations'] && [] === $openApi['candidates']) {
            return $this->result(
                'failed',
                'External API operations exist but no Canon058-compatible canonical OpenAPI source was discovered.',
                array_values($runtime['operations']),
            );
        }

        if (count($openApi['candidates']) > 1) {
            return $this->result(
                'failed',
                'Multiple canonical OpenAPI candidates exist; declare canonical_openapi_path before method parity can be evaluated.',
                $openApi['candidates'],
            );
        }

        $missingFromOpenApi = array_values(array_diff_key($runtime['operations'], $openApi['operations']));
        $missingFromRuntime = array_values(array_diff_key($openApi['operations'], $runtime['operations']));

        if ([] !== $missingFromOpenApi || [] !== $missingFromRuntime) {
            $evidence = [];
            foreach ($missingFromOpenApi as $operation) {
                $evidence[] = 'runtime operation missing from OpenAPI: '.$operation;
            }
            foreach ($missingFromRuntime as $operation) {
                $evidence[] = 'OpenAPI operation missing from runtime: '.$operation;
            }
            foreach ($runtime['warnings'] as $warning) {
                $evidence[] = 'warning: '.$warning;
            }

            return $this->result(
                'failed',
                'External API runtime methods and canonical OpenAPI methods are not mirrored.',
                $evidence,
            );
        }

        if ([] !== $runtime['warnings']) {
            return $this->result(
                'warning',
                'Deterministic external API methods are mirrored; contextual grammar-backed surfaces need an explicit operation inventory provider.',
                $runtime['warnings'],
                'warning',
            );
        }

        return $this->result(
            'passed',
            sprintf('External API methods are mirrored with canonical OpenAPI (%d operation(s)).', count($runtime['operations'])),
        );
    }

    /**
     * @return array{
     *   operations: array<string,string>,
     *   warnings: list<string>,
     *   hard_violations: list<string>
     * }
     */
    private function runtimeOperations(GateRuleContext $context): array
    {
        $operations = [];
        $warnings = [];
        $hardViolations = [];

        foreach (array_merge($this->yamlRoutes($context), $this->attributeRoutes($context)) as $route) {
            if (!$this->isExternalApiPath($route['path']) || $this->isApiDocumentationPath($route['path'])) {
                continue;
            }
            if (GateRoutePolicy::excludes($route, $context->profile)) {
                continue;
            }

            if ($route['grammar_backed']) {
                $warnings[] = sprintf(
                    '%s is grammar-backed and requires an operation inventory provider [%s in %s]',
                    $route['path'],
                    $route['name'],
                    $route['source'],
                );
                continue;
            }

            $path = $this->normalizePath($route['path']);
            if ([] === $route['methods']) {
                $hardViolations[] = sprintf(
                    '%s has no explicit HTTP methods; external API method parity requires a bounded method set [%s in %s]',
                    $path,
                    $route['name'],
                    $route['source'],
                );
                continue;
            }

            foreach ($route['methods'] as $method) {
                $operation = $method.' '.$path;
                $operations[$operation] = $operation;
            }
        }

        return [
            'operations' => $operations,
            'warnings' => array_values(array_unique($warnings)),
            'hard_violations' => array_values(array_unique($hardViolations)),
        ];
    }

    /**
     * @return list<array{name:string,path:string,methods:list<string>,source:string,grammar_backed:bool}>
     */
    private function yamlRoutes(GateRuleContext $context): array
    {
        $config = $context->targetPath.DIRECTORY_SEPARATOR.'config';
        if (!is_dir($config)) {
            return [];
        }

        $routes = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($config, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || !in_array(strtolower($file->getExtension()), ['yaml', 'yml'], true)) {
                continue;
            }
            if (!str_contains(str_replace('\\', '/', $file->getPathname()), '/routes')) {
                continue;
            }

            try {
                $document = Yaml::parseFile($file->getPathname());
            } catch (ParseException) {
                continue;
            }
            if (!is_array($document)) {
                continue;
            }

            $relative = $this->relative($context, $file->getPathname());
            foreach ($document as $name => $definition) {
                if (!is_string($name) || !is_array($definition)) {
                    continue;
                }

                $path = $definition['path'] ?? null;
                if (!is_string($path) || '' === trim($path)) {
                    continue;
                }

                $routes[] = [
                    'name' => $name,
                    'path' => $path,
                    'methods' => $this->normalizeMethods($definition['methods'] ?? []),
                    'source' => $relative,
                    'grammar_backed' => $this->isGrammarBackedPath($path),
                ];
            }
        }

        return $routes;
    }

    /**
     * @return list<array{name:string,path:string,methods:list<string>,source:string,grammar_backed:bool}>
     */
    private function attributeRoutes(GateRuleContext $context): array
    {
        $src = $context->targetPath.DIRECTORY_SEPARATOR.'src';
        if (!is_dir($src)) {
            return [];
        }

        $routes = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || 'php' !== $file->getExtension()) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if (false === $contents || !str_contains($contents, '#[Route')) {
                continue;
            }

            $relative = $this->relative($context, $file->getPathname());
            if (false === preg_match_all('/#\[Route\s*\((?<args>.*?)\)\]/s', $contents, $matches)) {
                continue;
            }

            foreach ($matches['args'] as $index => $arguments) {
                $path = $this->attributePath($arguments);
                if (null === $path) {
                    continue;
                }

                $routes[] = [
                    'name' => 'attribute-'.($index + 1),
                    'path' => $path,
                    'methods' => $this->attributeMethods($arguments),
                    'source' => $relative,
                    'grammar_backed' => $this->isGrammarBackedPath($path),
                ];
            }
        }

        return $routes;
    }

    /**
     * @return array{candidates:list<string>,operations:array<string,string>}
     */
    private function openApiOperations(GateRuleContext $context): array
    {
        $candidates = $this->openApiCandidates($context);
        if (1 !== count($candidates)) {
            return ['candidates' => $candidates, 'operations' => []];
        }

        try {
            $document = Yaml::parseFile($context->targetPath.DIRECTORY_SEPARATOR.$candidates[0]);
        } catch (ParseException) {
            return ['candidates' => $candidates, 'operations' => []];
        }

        if (!is_array($document) || !is_array($document['paths'] ?? null)) {
            return ['candidates' => $candidates, 'operations' => []];
        }

        $operations = [];
        foreach ($document['paths'] as $path => $definition) {
            if (!is_string($path) || !is_array($definition) || !$this->isExternalApiPath($path) || $this->isApiDocumentationPath($path)) {
                continue;
            }

            $normalizedPath = $this->normalizePath($path);
            foreach (self::OPENAPI_METHODS as $method) {
                if (!isset($definition[$method]) || !is_array($definition[$method])) {
                    continue;
                }

                $operation = strtoupper($method).' '.$normalizedPath;
                $operations[$operation] = $operation;
            }
        }

        return ['candidates' => $candidates, 'operations' => $operations];
    }

    /** @return list<string> */
    private function openApiCandidates(GateRuleContext $context): array
    {
        $subjectPrefix = $this->subjectPrefix($context);
        if (null === $subjectPrefix) {
            return [];
        }

        foreach (['canonical_openapi_path', 'openapi_contract_path', 'openapi_path', 'api_openapi_path'] as $key) {
            $declared = $this->profileString($context, $key);
            if (null === $declared) {
                continue;
            }

            $declared = ltrim(str_replace('\\', '/', $declared), '/');
            if (is_file($context->targetPath.DIRECTORY_SEPARATOR.$declared) && $this->isCanonicalOpenApiSource($declared, $subjectPrefix)) {
                return [$declared];
            }

            return [];
        }

        $root = $context->targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openapi';
        if (!is_dir($root)) {
            return [];
        }

        $candidates = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }

            $relative = $this->relative($context, $file->getPathname());
            if ($this->isCanonicalOpenApiSource($relative, $subjectPrefix)) {
                $candidates[] = $relative;
            }
        }

        sort($candidates);

        return $candidates;
    }

    private function subjectPrefix(GateRuleContext $context): ?string
    {
        $composerPath = $context->targetPath.'/composer.json';
        if (!is_file($composerPath)) {
            return null;
        }

        $composer = json_decode((string) file_get_contents($composerPath), true);
        if (!is_array($composer) || !is_string($composer['name'] ?? null)) {
            return null;
        }

        $tokens = explode('/', strtolower($composer['name']));
        if (2 !== count($tokens) || '' === $tokens[1]) {
            return null;
        }

        return str_replace('-', '_', $tokens[1]).'_';
    }

    private function isCanonicalOpenApiSource(string $path, string $subjectPrefix): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $basename = strtolower(basename($normalized));
        $basename = str_ends_with($basename, '.yml') ? substr($basename, 0, -4).'.yaml' : $basename;

        return str_starts_with($normalized, 'config/openapi/')
            && str_starts_with($basename, $subjectPrefix)
            && str_ends_with($basename, '_openapi.yaml');
    }

    private function attributePath(string $arguments): ?string
    {
        if (1 === preg_match('/^\s*[\'\"](?<path>[^\'\"]+)[\'\"]/', $arguments, $match)) {
            return $match['path'];
        }

        if (1 === preg_match('/\bpath\s*:\s*[\'\"](?<path>[^\'\"]+)[\'\"]/', $arguments, $match)) {
            return $match['path'];
        }

        return null;
    }

    /** @return list<string> */
    private function attributeMethods(string $arguments): array
    {
        if (1 !== preg_match('/\bmethods\s*:\s*(?<methods>\[[^\]]*\]|[\'\"][^\'\"]+[\'\"])/', $arguments, $match)) {
            return [];
        }

        return $this->normalizeMethods($match['methods']);
    }

    /** @return list<string> */
    private function normalizeMethods(mixed $methods): array
    {
        if (is_string($methods)) {
            if (str_starts_with(trim($methods), '[')) {
                preg_match_all('/[\'\"](?<method>[A-Za-z]+)[\'\"]/', $methods, $matches);
                $methods = $matches['method'];
            } else {
                $methods = [trim($methods, " \t\n\r\0\x0B'\"")];
            }
        }

        if (!is_array($methods)) {
            return [];
        }

        $normalized = [];
        foreach ($methods as $method) {
            if (!is_string($method) || '' === trim($method)) {
                continue;
            }
            $normalized[] = strtoupper(trim($method));
        }

        return array_values(array_unique($normalized));
    }

    private function isExternalApiPath(string $path): bool
    {
        return str_starts_with($this->normalizePath($path), '/api/');
    }

    private function isApiDocumentationPath(string $path): bool
    {
        return 1 === preg_match('#^/api/(?:doc|docs)(?:/|$)#', $this->normalizePath($path));
    }

    private function isGrammarBackedPath(string $path): bool
    {
        return str_contains($path, '{crudPath}') || str_contains($path, '{path}') || str_contains($path, '<path>');
    }

    private function normalizePath(string $path): string
    {
        $normalized = '/'.trim($path, '/');

        return '/' === $normalized ? '/' : rtrim($normalized, '/');
    }
}
