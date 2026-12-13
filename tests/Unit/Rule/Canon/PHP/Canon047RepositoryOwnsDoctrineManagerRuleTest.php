<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon047RepositoryOwnsDoctrineManagerRule;
use PHPUnit\Framework\TestCase;

final class Canon047RepositoryOwnsDoctrineManagerRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon047-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Service', 0777, true);
        mkdir($this->root.'/src/Repository', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (['src/Service/ExampleService.php', 'src/Repository/ExampleRepository.php'] as $relative) {
            $path = $this->root.'/'.$relative;
            if (is_file($path)) {
                unlink($path);
            }
        }
        @rmdir($this->root.'/src/Service');
        @rmdir($this->root.'/src/Repository');
        @rmdir($this->root.'/src');
        @rmdir($this->root);
    }

    public function testRepositoryMayDependOnEntityManager(): void
    {
        file_put_contents(
            $this->root.'/src/Repository/ExampleRepository.php',
            "<?php\nnamespace App\\Repository;\nuse Doctrine\\ORM\\EntityManagerInterface;\nfinal class ExampleRepository { public function __construct(private EntityManagerInterface \$entityManager) {} }\n",
        );

        $result = (new Canon047RepositoryOwnsDoctrineManagerRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testServiceMayNotDependOnEntityManager(): void
    {
        file_put_contents(
            $this->root.'/src/Service/ExampleService.php',
            "<?php\nnamespace App\\Service;\nuse Doctrine\\ORM\\EntityManagerInterface;\nfinal class ExampleService { public function __construct(private EntityManagerInterface \$entityManager) {} }\n",
        );

        $result = (new Canon047RepositoryOwnsDoctrineManagerRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('src/Service/ExampleService.php', implode(' | ', $result->evidence));
    }

    public function testServiceMayNotDependOnManagerRegistry(): void
    {
        file_put_contents(
            $this->root.'/src/Service/ExampleService.php',
            "<?php\nnamespace App\\Service;\nuse Doctrine\\Persistence\\ManagerRegistry;\nfinal class ExampleService { public function __construct(private ManagerRegistry \$registry) {} }\n",
        );

        $result = (new Canon047RepositoryOwnsDoctrineManagerRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
    }
}
