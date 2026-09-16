<?php

declare(strict_types=1);

namespace Gating\Gate\Rule\Canon;

use Gating\Gate\Contract\RuleContext;
use Gating\Gate\Contract\RuleResult;

final class Canon048NoRuntimeContainerAccessRule extends AbstractCanonRule
{
    private const CONTAINER_TYPES = [
        'Psr\\Container\\ContainerInterface',
        'Symfony\\Component\\DependencyInjection\\ContainerInterface',
        'Symfony\\Component\\DependencyInjection\\ServiceLocator',
    ];

    public function id(): string
    {
        return 'canon.048.no_runtime_container_access';
    }

    public function check(RuleContext $context): RuleResult
    {
        $hits = [];

        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (str_starts_with($relative, 'src/DependencyInjection/') || 'src/Kernel.php' === $relative || 1 === preg_match('#^src/[^/]+Bundle\.php$#', $relative)) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            foreach (self::CONTAINER_TYPES as $type) {
                if (!str_contains($contents, $type)) {
                    continue;
                }

                $hits[] = sprintf('%s: runtime container dependency %s is allowed only in framework/bootstrap integration.', $relative, $type);
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Runtime source does not use the container as an application dependency.')
            : $this->result('failed', 'Runtime container/service-locator dependency found outside bootstrap integration.', array_values(array_unique($hits)));
    }
}
