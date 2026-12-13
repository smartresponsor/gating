<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Rule\Canon\GateAbstractCanonRule;

final class Canon047RepositoryOwnsDoctrineManagerRule extends GateAbstractCanonRule
{
    private const array MANAGER_TYPES = [
        'Doctrine\\ORM\\EntityManagerInterface',
        'Doctrine\\Persistence\\ManagerRegistry',
    ];

    public function id(): string
    {
        return 'canon.047.repository_owns_doctrine_manager';
    }

    public function check(GateRuleContext $context): GateRuleResult
    {
        $hits = [];

        foreach ($this->phpFiles($context) as $file) {
            $relative = $this->relative($context, $file->getPathname());
            if (str_starts_with($relative, 'src/Repository/')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            foreach (self::MANAGER_TYPES as $managerType) {
                if (!str_contains($contents, $managerType)) {
                    continue;
                }

                $hits[] = sprintf('%s: direct dependency on %s is allowed only under src/Repository/.', $relative, $managerType);
            }
        }

        return [] === $hits
            ? $this->result('passed', 'Doctrine manager dependencies are repository-owned.')
            : $this->result('failed', 'Doctrine manager dependency found outside src/Repository/.', array_values(array_unique($hits)));
    }
}
