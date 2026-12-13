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
 * Mirrors external Symfony API route paths against the canonical OpenAPI contract.
 */
final class Canon056ExternalApiOpenApiParityRule extends GateAbstractCanonRule
{
    private const array OPENAPI_METHODS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace'];

    public function id(): string
    {
        return 'canon.056.external_api_openapi_parity';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $routes = $this->runtimeApiRoutes($context);
        $openApi = $this->openApiOperations($context);

        if ([] === $routes && [] === $openApi['paths'] && [] === $openApi['candidates']) {
            return $this->result('skipped', 'No external runtime API routes or OpenAPI contract were discovered.');
        }

        if ([] !== $routes && [] === $openApi['candidates']) {
            return $this->result('failed', 'External runtime API routes exist but no canonical OpenAPI document was discovered.', $this->routeEvidence($routes));
        }

        if (count($openApi['candidates']) > 1) {
            return $this->result('failed', 'Multiple OpenAPI candidates were discovered; declare a canonical OpenAPI path in the Gating profile.', $openApi['candidates']);
        }

        if ([] !== $openApi['errors']) {
            return $this->result('failed', 'Canonical OpenAPI document could not be read deterministically.', $openApi['errors']);
        }

        $runtimePaths = [];
        $warnings = [];

        foreach ($routes as $route) {
            if ($route['grammar_backed']) {
                $warnings[] = sprintf('%s is grammar-backed and requires an operation inventory provider [%s in %s]', $route['path'], $route['name'], $route['source']);
                continue;
            }

            $path = $this->normalizePath($route['path']);
            $runtimePaths[$path] = $path;
        }

        $openApiPaths = $openApi['paths'];
        $missingFromOpenApi = array_values(array_diff_key($runtimePaths, $openApiPaths));
        $missingFromRuntime = array_values(array_diff_key($openApiPaths, $runtimePaths));

        if ([] !== $missingFromOpenApi || [] !== $missingFromRuntime) {
            $evidence = [];
            foreach ($missingFromOpenApi as $path) {
                $evidence[] = 'runtime path missing from OpenAPI: '.$path;
            }
            foreach ($missingFromRuntime as $path) {
                $evidence[] = 'OpenAPI path missing from runtime: '.$path;
            }
            foreach ($warnings as $warning) {
                $evidence[] = 'warning: '.$warning;
            }

            return $this->result('failed', 'External API runtime paths and OpenAPI paths are not mirrored.', $evidence);
        }

        if ([] !== $warnings) {
            return $this->result('warning', 'External API paths are mirrored; contextual path surfaces need an explicit inventory provider.', array_values(array_unique($warnings)), 'warning');
        }

        return $this->result('passed', sprintf('External API paths are mirrored with OpenAPI (%d path(s)).', count($runtimePaths)));
    }

    /**
     * @return list<array{name:string,path:string,methods:list<string>,source:string,grammar_backed:bool}>
     */
    private function runtimeApiRoutes(GateRuleContext $context): array
    {
        $routes = array_merge($this->yamlRoutes($context), $this->attributeRoutes($context));
        $unique = [];

        foreach ($routes as $route) {
            if (!$this->isExternalApiPath($route['path'])) {
                continue;
            }
            if ($this->isApiDocumentationPath($route['path'])) {
                continue;
            }
            if (GateRoutePolicy::excludes($route, $context->profile)) {
                continue;
            }

            $unique[$route['source'].'|'.$route['name'].'|'.$route['path'].'|'.implode(',', $route['methods'])] = $route;
        }

        return array_values($unique);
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
     * @return array{candidates:list<string>,paths:array<string,string>,operations:array<string,string>,errors:list<string>}
     */
    private function openApiOperations(GateRuleContext $context): array
    {
        $candidates = $this->openApiCandidates($context);
        if (1 !== count($candidates)) {
            return ['candidates' => $candidates, 'paths' => [], 'operations' => [], 'errors' => []];
        }

        $path = $context->targetPath.DIRECTORY_SEPARATOR.$candidates[0];
        try {
            $document = $this->readOpenApiDocument($path);
        } catch (\Throwable) {
            return [
                'candidates' => $candidates,
                'paths' => [],
                'operations' => [],
                'errors' => [$candidates[0].' could not be parsed as OpenAPI YAML/JSON.'],
            ];
        }

        if (!is_array($document) || !is_array($document['paths'] ?? null)) {
            return [
                'candidates' => $candidates,
                'paths' => [],
                'operations' => [],
                'errors' => [$candidates[0].' does not contain a readable OpenAPI paths map.'],
            ];
        }

        $paths = [];
        $operations = [];
        foreach ($document['paths'] as $apiPath => $definition) {
            if (!is_string($apiPath) || !is_array($definition) || !$this->isExternalApiPath($apiPath) || $this->isApiDocumentationPath($apiPath)) {
                continue;
            }

            $normalizedPath = $this->normalizePath($apiPath);
            $paths[$normalizedPath] = $normalizedPath;
            foreach (self::OPENAPI_METHODS as $method) {
                if (isset($definition[$method]) && is_array($definition[$method])) {
                    $operation = strtoupper($method).' '.$normalizedPath;
                    $operations[$operation] = $operation;
                }
            }
        }

        return ['candidates' => $candidates, 'paths' => $paths, 'operations' => $operations, 'errors' => []];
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

        $openApiRoot = $context->targetPath.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openapi';
        if (!is_dir($openApiRoot)) {
            return [];
        }

        $candidates = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($openApiRoot, \FilesystemIterator::SKIP_DOTS));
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

        return str_starts_with($normalized, 'config/openapi/') && str_starts_with($basename, $subjectPrefix) && str_ends_with($basename, '_openapi.yaml');
    }

    /** @return array<string,mixed>|null */
    private function readOpenApiDocument(string $path): ?array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ('json' === $extension) {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        }

        $parsed = Yaml::parseFile($path);

        return is_array($parsed) ? $parsed : null;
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

    /**
     * @param list<array{name:string,path:string,methods:list<string>,source:string,grammar_backed:bool}> $routes
     *
     * @return list<string>
     */
    private function routeEvidence(array $routes): array
    {
        return array_map(
            static fn (array $route): string => sprintf('%s [%s in %s]', $route['path'], $route['name'], $route['source']),
            $routes,
        );
    }
}
