<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Database;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Database\GateDatabaseTablePrefixRule;
use PHPUnit\Framework\TestCase;

final class GateDatabaseTablePrefixRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-db-prefix-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Entity', 0777, true);
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($this->root);
    }

    public function testDoctrineAttributeTableNameUsesDeclaredPrefix(): void
    {
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'message_outbox_message')]
final class ExampleEntity {}
PHP);

        $result = (new GateDatabaseTablePrefixRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['database_prefix' => 'message_']],
        ));

        self::assertSame('passed', $result->status);
    }

    public function testCanonicalRootMayEqualOwnershipStem(): void
    {
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'message')]
final class ExampleEntity {}
PHP);

        $result = (new GateDatabaseTablePrefixRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['database_prefix' => 'message_']],
        ));

        self::assertSame('passed', $result->status);
    }

    public function testRepeatedOwnershipTokenFails(): void
    {
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'message_message_attachment')]
final class ExampleEntity {}
PHP);

        $result = (new GateDatabaseTablePrefixRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['database_prefix' => 'message_']],
        ));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('must be applied exactly once', implode(' | ', $result->evidence));
    }

    public function testDoctrineAttributeTableNameWithoutDeclaredPrefixFails(): void
    {
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'outbox_message')]
final class ExampleEntity {}
PHP);

        $result = (new GateDatabaseTablePrefixRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['database_prefix' => 'message_']],
        ));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('outbox_message', implode(' | ', $result->evidence));
    }

    public function testNestedUniqueConstraintNameIsNotTreatedAsTableName(): void
    {
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'message_outbox_message',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'uniq_message_outbox_external_id', columns: ['external_id']),
    ],
)]
final class ExampleEntity {}
PHP);

        $result = (new GateDatabaseTablePrefixRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['database_prefix' => 'message_']],
        ));

        self::assertSame('passed', $result->status);
    }
}
