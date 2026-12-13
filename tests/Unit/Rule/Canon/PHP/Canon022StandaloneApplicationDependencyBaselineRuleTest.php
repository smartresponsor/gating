<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon022StandaloneApplicationDependencyBaselineRule;
use PHPUnit\Framework\TestCase;

final class Canon022StandaloneApplicationDependencyBaselineRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon022-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/bin', 0777, true);
        mkdir($this->root.'/config', 0777, true);
        file_put_contents($this->root.'/bin/console', "#!/usr/bin/env php\n");
        file_put_contents($this->root.'/config/bundles.php', "<?php return [App\\Failing\\FailingBundle::class => ['all' => true]];\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->root.'/composer.json');
        @unlink($this->root.'/composer.prod.json');
        @unlink($this->root.'/bin/console');
        @unlink($this->root.'/config/bundles.php');
        @rmdir($this->root.'/bin');
        @rmdir($this->root.'/config');
        @rmdir($this->root);
    }

    public function testEnvelopingIsOptionalForStandaloneApplications(): void
    {
        $this->writeComposer([
            'require' => [
                'cruding/crud' => 'dev-master',
                'collectioning/collection' => 'dev-master',
                'tabling/table' => 'dev-master',
                'viewing/view' => 'dev-master',
                'interfacing/interface' => 'dev-master',
                'objecting/object' => 'dev-master',
                'failing/failure' => 'dev-master',
                'easycorp/easyadmin-bundle' => '^5.0',
            ],
        ]);

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testEnvelopingPackageItselfIsExemptFromMandatoryBaseline(): void
    {
        $this->writeComposer([
            'name' => 'enveloping/envelope',
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.1',
            ],
        ]);

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
        self::assertStringContainsString('Enveloping', $result->message);
    }

    public function testMandatoryBaselineStillFailsWhenRequiredPackageIsMissing(): void
    {
        $this->writeComposer([
            'require' => [
                'cruding/crud' => 'dev-master',
                'collectioning/collection' => 'dev-master',
                'tabling/table' => 'dev-master',
                'viewing/view' => 'dev-master',
                'interfacing/interface' => 'dev-master',
                'objecting/object' => 'dev-master',
                'failing/failure' => 'dev-master',
            ],
        ]);

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('easycorp/easyadmin-bundle', implode(' ', $result->evidence));
    }

    public function testBaselinePackageDoesNotRequireItself(): void
    {
        $this->writeComposer([
            'name' => 'tabling/table',
            'require' => [
                'cruding/crud' => 'dev-master',
                'collectioning/collection' => 'dev-master',
                'viewing/view' => 'dev-master',
                'interfacing/interface' => 'dev-master',
                'objecting/object' => 'dev-master',
                'failing/failure' => 'dev-master',
                'easycorp/easyadmin-bundle' => '^5.0',
            ],
        ]);

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testProductionBaselineRequiresFailingDependency(): void
    {
        $development = [
            'require' => [
                'cruding/crud' => 'dev-master',
                'collectioning/collection' => 'dev-master',
                'tabling/table' => 'dev-master',
                'viewing/view' => 'dev-master',
                'interfacing/interface' => 'dev-master',
                'objecting/object' => 'dev-master',
                'failing/failure' => 'dev-master',
                'easycorp/easyadmin-bundle' => '^5.0',
            ],
        ];
        $production = $development;
        unset($production['require']['failing/failure']);
        $this->writeComposer($development, $production);

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('composer.prod.json:require is missing direct runtime dependency failing/failure', implode(' | ', $result->evidence));
    }

    public function testStandaloneBaselineRequiresFailingBundleActivation(): void
    {
        $this->writeComposer([
            'require' => [
                'cruding/crud' => 'dev-master',
                'collectioning/collection' => 'dev-master',
                'tabling/table' => 'dev-master',
                'viewing/view' => 'dev-master',
                'interfacing/interface' => 'dev-master',
                'objecting/object' => 'dev-master',
                'failing/failure' => 'dev-master',
                'easycorp/easyadmin-bundle' => '^5.0',
            ],
        ]);
        file_put_contents($this->root.'/config/bundles.php', "<?php return [];\n");

        $result = (new Canon022StandaloneApplicationDependencyBaselineRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('App\\Failing\\FailingBundle', implode(' | ', $result->evidence));
    }

    /**
     * @param array<string, mixed>      $composer
     * @param array<string, mixed>|null $production
     */
    private function writeComposer(array $composer, ?array $production = null): void
    {
        file_put_contents(
            $this->root.'/composer.json',
            json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );
        file_put_contents(
            $this->root.'/composer.prod.json',
            json_encode($production ?? $composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );
    }
}
