<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon067RepositoryRootEntityRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Canon067RepositoryRootEntityRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon067-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testCanonicalComponentRequiresComposerSubjectRootEntity(): void
    {
        $this->writeComposer('ordering/order', ['type' => 'symfony-bundle']);

        $result = (new Canon067RepositoryRootEntityRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('src/Entity/Order/OrderEntity.php', implode(' | ', $result->evidence));
    }

    public function testCanonicalComponentPassesWithComposerSubjectRootEntity(): void
    {
        $this->writeComposer('ordering/order', ['type' => 'symfony-bundle']);
        mkdir($this->root.'/src/Entity/Order', 0777, true);
        file_put_contents(
            $this->root.'/src/Entity/Order/OrderEntity.php',
            "<?php\ndeclare(strict_types=1);\nnamespace App\\Ordering\\Entity\\Order;\nclass OrderEntity {}\n",
        );

        $result = (new Canon067RepositoryRootEntityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    #[DataProvider('exemptPackageProvider')]
    public function testExplicitCapabilityExceptionsDoNotRequireAnyEntity(string $package): void
    {
        $this->writeComposer($package, ['type' => 'symfony-bundle']);

        $result = (new Canon067RepositoryRootEntityRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
        self::assertStringContainsString('explicitly exempt', $result->message);
    }

    /** @return iterable<string, array{string}> */
    public static function exemptPackageProvider(): iterable
    {
        yield 'Interfacing' => ['interfacing/interface'];
        yield 'Viewing' => ['viewing/view'];
        yield 'Gating' => ['gating/gate'];
    }

    public function testNonComponentComposerPackageIsOutsideRuleScope(): void
    {
        $this->writeComposer('canonization/canon');

        $result = (new Canon067RepositoryRootEntityRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
    }

    /** @param array<string, mixed> $extra */
    private function writeComposer(string $name, array $extra = []): void
    {
        file_put_contents(
            $this->root.'/composer.json',
            json_encode(['name' => $name] + $extra, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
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
