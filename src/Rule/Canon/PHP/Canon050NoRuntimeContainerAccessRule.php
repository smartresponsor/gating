<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon050NoRuntimeContainerAccessRule extends GateAbstractCanonRule
{
    private const array CONTAINER_TYPES = [
        \Psr\Container\ContainerInterface::class,
        'Symfony\\Component\\DependencyInjection\\ContainerInterface',
        'Symfony\\Component\\DependencyInjection\\ServiceLocator',
    ];

    public function id(): string
    {
        return 'canon.050.no_runtime_container_access';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $hits = [];

        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (
                str_starts_with($relative, 'src/Rule/Canon/')
                || str_starts_with($relative, 'src/DependencyInjection/')
                || 'src/Kernel.php' === $relative
                || 1 === preg_match('#^src/[^/]+Bundle\.php$#', $relative)
            ) {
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
