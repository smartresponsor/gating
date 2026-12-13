<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon004SubjectFolderPlacementRule;
use PHPUnit\Framework\TestCase;

final class Canon004SubjectFolderPlacementRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon004-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Entity/Attachment/Persistence', 0777, true);
        mkdir($this->root.'/src/Service/Crud', 0777, true);
        mkdir($this->root.'/src/Service/Operation/Crud', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach ([
            'src/Entity/Attachment/Persistence/AttachmentEntity.php',
            'src/Entity/Attachment/AttachmentEntity.php',
            'src/Entity/Attachment/Attachment.php',
            'src/Service/Crud/CrudApiCreateOperation.php',
            'src/Service/Operation/Crud/CrudApiCreateOperation.php',
        ] as $relative) {
            $path = $this->root.'/'.$relative;
            if (is_file($path)) {
                unlink($path);
            }
        }

        @rmdir($this->root.'/src/Entity/Attachment/Persistence');
        @rmdir($this->root.'/src/Entity/Attachment');
        @rmdir($this->root.'/src/Entity');
        @rmdir($this->root.'/src/Service/Operation/Crud');
        @rmdir($this->root.'/src/Service/Operation');
        @rmdir($this->root.'/src/Service/Crud');
        @rmdir($this->root.'/src/Service');
        @rmdir($this->root.'/src');
        @rmdir($this->root);
    }

    public function testCanonicalEntityDomainDepthDoesNotFailWithoutSubjectProfile(): void
    {
        file_put_contents($this->root.'/src/Entity/Attachment/AttachmentEntity.php', "<?php\nfinal class AttachmentEntity {}\n");

        $result = (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
        self::assertSame([], $result->evidence);
    }

    public function testEntityTerminalClassRequiresEntitySuffix(): void
    {
        file_put_contents($this->root.'/src/Entity/Attachment/Attachment.php', "<?php\nfinal class Attachment {}\n");

        $result = (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('must use the Entity suffix', implode(' | ', $result->evidence));
    }

    public function testAdditionalEntityDirectionFailsWithoutSubjectProfile(): void
    {
        file_put_contents($this->root.'/src/Entity/Attachment/Persistence/AttachmentEntity.php', "<?php\nfinal class AttachmentEntity {}\n");

        $result = (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('src/Entity/Attachment/Persistence/AttachmentEntity.php', implode(' | ', $result->evidence));
        self::assertStringContainsString('Entity/<DomainToken>/<EntityClass>', implode(' | ', $result->evidence));
    }

    public function testSubjectImmediatelyBelowTechnicalRoleFails(): void
    {
        file_put_contents($this->root.'/src/Service/Crud/CrudApiCreateOperation.php', "<?php\nfinal class CrudApiCreateOperation {}\n");

        $result = (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['subject_tokens' => ['Crud']]],
        ));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('src/Service/Crud/CrudApiCreateOperation.php uses Crud before level 4', implode(' | ', $result->evidence));
    }

    public function testSubjectAtFourthPathLevelPasses(): void
    {
        file_put_contents($this->root.'/src/Service/Operation/Crud/CrudApiCreateOperation.php', "<?php\nfinal class CrudApiCreateOperation {}\n");

        $result = (new Canon004SubjectFolderPlacementRule())->check(new GateRuleContext(
            $this->root,
            ['component' => ['subject_tokens' => ['Crud']]],
        ));

        self::assertSame('passed', $result->status);
        self::assertSame([], $result->evidence);
    }
}
