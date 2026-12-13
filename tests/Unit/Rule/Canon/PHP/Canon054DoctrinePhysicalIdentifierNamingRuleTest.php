<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon054DoctrinePhysicalIdentifierNamingRule;
use PHPUnit\Framework\TestCase;

final class Canon054DoctrinePhysicalIdentifierNamingRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon054-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Entity', 0777, true);
        mkdir($this->root.'/config/packages', 0777, true);
        mkdir($this->root.'/bin', 0777, true);
        $this->writeComposer();
        file_put_contents($this->root.'/bin/console', '');
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testCanonicalAttributeMetadataAndUnderscoreStrategyPass(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity
{
    #[ORM\Column(name: 'deleted_at')]
    private ?\DateTimeImmutable $deletedAt = null;
}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testCamelCasePhysicalColumnFails(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity
{
    #[ORM\Column(name: 'deletedAt')]
    private ?\DateTimeImmutable $deletedAt = null;
}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('deletedAt', implode(' | ', $result->evidence));
    }

    public function testHistoricalSrTablePrefixFails(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'sr_project')]
final class ExampleEntity {}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('prohibited historical sr_', implode(' | ', $result->evidence));
    }

    public function testImplicitUniqueAttributeFails(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity
{
    #[ORM\Column(name: 'external_key', unique: true)]
    private string $externalKey;
}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('implicit Doctrine unique:true', implode(' | ', $result->evidence));
    }

    public function testStandaloneObjectIdentityConsumerRequiresObjectBundle(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents($this->root.'/config/bundles.php', "<?php\nreturn [];\n");
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use App\Objecting\EntityInterface\ObjectIdentifiedInterface;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity implements ObjectIdentifiedInterface {}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('must register App\\Objecting\\ObjectBundle', implode(' | ', $result->evidence));
    }

    public function testDynamicObjectBundleRegistrationIsAccepted(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents(
            $this->root.'/config/bundles.php',
            "<?php\nreturn ['App\\Objecting\\ObjectBundle' => ['all' => true]];\n",
        );
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use App\Objecting\EntityInterface\ObjectIdentifiedInterface;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity implements ObjectIdentifiedInterface {}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testCustomKernelMustAlsoRegisterObjectBundle(): void
    {
        $this->writeDoctrineConfig(true);
        file_put_contents(
            $this->root.'/config/bundles.php',
            "<?php\nreturn [App\\Objecting\\ObjectBundle::class => ['all' => true]];\n",
        );
        mkdir($this->root.'/tests/Support', 0777, true);
        file_put_contents($this->root.'/tests/Support/TestKernel.php', <<<'PHP'
<?php
final class TestKernel
{
    public function registerBundles(): iterable
    {
        return [
            new Symfony\Bundle\FrameworkBundle\FrameworkBundle(),
        ];
    }
}
PHP);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use App\Objecting\EntityInterface\ObjectIdentifiedInterface;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'example_record')]
final class ExampleEntity implements ObjectIdentifiedInterface {}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('custom registerBundles()', implode(' | ', $result->evidence));
    }

    public function testStandaloneOrmWithoutUnderscoreStrategyFails(): void
    {
        $this->writeDoctrineConfig(false);
        file_put_contents($this->root.'/src/Entity/ExampleEntity.php', <<<'PHP'
<?php
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
final class ExampleEntity {}
PHP);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('underscore_number_aware', implode(' | ', $result->evidence));
    }

    public function testXmlMappingPhysicalNamesAreChecked(): void
    {
        $this->writeDoctrineConfig(true);
        mkdir($this->root.'/src/Doctrine/Mapping', 0777, true);
        file_put_contents($this->root.'/src/Doctrine/Mapping/Example.orm.xml', <<<'XML'
<doctrine-mapping>
  <entity name="Example" table="example_record">
    <field name="deletedAt" column="deletedAt" type="datetime_immutable"/>
  </entity>
</doctrine-mapping>
XML);

        $result = (new Canon054DoctrinePhysicalIdentifierNamingRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('deletedAt', implode(' | ', $result->evidence));
    }

    private function writeComposer(): void
    {
        file_put_contents($this->root.'/composer.json', json_encode([
            'name' => 'example/example',
            'require' => [
                'doctrine/orm' => '^3.3',
                'doctrine/doctrine-bundle' => '^3.2',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function writeDoctrineConfig(bool $canonicalStrategy): void
    {
        $strategy = $canonicalStrategy
            ? "        naming_strategy: doctrine.orm.naming_strategy.underscore_number_aware\n"
            : '';

        file_put_contents(
            $this->root.'/config/packages/doctrine.yaml',
            "doctrine:\n  orm:\n    entity_managers:\n      default:\n".$strategy."        mappings:\n          Example:\n            type: attribute\n",
        );
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
