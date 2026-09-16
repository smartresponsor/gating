<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon047EntityHasNoOrchestrationDependencyRule extends AbstractCanonRule
{
    private const RUNTIME_TYPES = [
        'Symfony\\Component\\Messenger\\MessageBusInterface',
        'Symfony\\Component\\DependencyInjection\\ContainerInterface',
        'Psr\\Container\\ContainerInterface',
        'Symfony\\Contracts\\HttpClient\\HttpClientInterface',
        'Symfony\\Component\\Mailer\\MailerInterface',
        'Symfony\\Component\\Notifier\\NotifierInterface',
        'Symfony\\Component\\HttpFoundation\\RequestStack',
    ];

    private const PROJECT_ROLE_TOKENS = ['\\Controller\\', '\\Handler\\', '\\Service\\', '\\Repository\\'];

    public function id(): string
    {
        return 'canon.047.entity_has_no_orchestration_dependency';
    }

    public function check(RuleContext $context): RuleResult
    {
        $prefixes = $this->sourceNamespacePrefixes($context);
        $hits = [];

        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (!str_starts_with($relative, 'src/Entity/')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            foreach (self::RUNTIME_TYPES as $type) {
                if (str_contains($contents, $type)) {
                    $hits[] = sprintf('%s: Entity directly references orchestration runtime type %s.', $relative, $type);
                }
            }

            preg_match_all('/^use\s+([^;]+);/mi', $contents, $imports);
            foreach ($imports[1] ?? [] as $import) {
                $import = preg_replace('/\s+as\s+\w+$/i', '', trim((string) $import));
                if (!$this->isProjectType($import, $prefixes)) {
                    continue;
                }
                foreach (self::PROJECT_ROLE_TOKENS as $token) {
                    if (str_contains('\\'.$import.'\\', $token)) {
                        $hits[] = sprintf('%s: Entity directly references project orchestration role %s.', $relative, $import);
                        break;
                    }
                }
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Entity classes have no prohibited orchestration dependencies.')
            : $this->result('failed', 'Prohibited orchestration dependency found in Entity.', array_values(array_unique($hits)));
    }

    /** @return list<string> */
    private function sourceNamespacePrefixes(RuleContext $context): array
    {
        $path = $context->targetPath.'/composer.json';
        if (!is_file($path)) {
            return [];
        }
        $composer = json_decode((string) file_get_contents($path), true);
        $psr4 = is_array($composer) ? ($composer['autoload']['psr-4'] ?? []) : [];
        if (!is_array($psr4)) {
            return [];
        }

        $prefixes = [];
        foreach ($psr4 as $prefix => $paths) {
            foreach ((array) $paths as $sourcePath) {
                if ('src/' === rtrim(str_replace('\\', '/', (string) $sourcePath), '/').'/' && is_string($prefix)) {
                    $prefixes[] = rtrim($prefix, '\\');
                }
            }
        }

        return $prefixes;
    }

    /** @param list<string> $prefixes */
    private function isProjectType(string $type, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($type === $prefix || str_starts_with($type, $prefix.'\\')) {
                return true;
            }
        }

        return false;
    }
}
