<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon041BehavioralUiTestToolingRule;
use App\Gating\Rule\Canon\PHP\Canon042BehavioralUiCoverageRule;
use PHPUnit\Framework\TestCase;

final class Canon041042EnvelopingApplicabilityTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-enveloping-ui-'.bin2hex(random_bytes(4));

        mkdir($this->root.'/bin', 0777, true);
        mkdir($this->root.'/config', 0777, true);
        mkdir($this->root.'/src', 0777, true);

        file_put_contents($this->root.'/bin/console', "#!/usr/bin/env php\n");
        file_put_contents($this->root.'/config/bundles.php', "<?php return [];\n");
        file_put_contents($this->root.'/src/Kernel.php', "<?php namespace App\\Enveloping; final class Kernel {}\n");
        file_put_contents($this->root.'/composer.json', json_encode([
            'name' => 'enveloping/envelope',
            'require' => [
                'php' => '^8.4',
                'symfony/framework-bundle' => '^8.1',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    protected function tearDown(): void
    {
        @unlink($this->root.'/composer.json');
        @unlink($this->root.'/bin/console');
        @unlink($this->root.'/config/bundles.php');
        @unlink($this->root.'/src/Kernel.php');
        @rmdir($this->root.'/bin');
        @rmdir($this->root.'/config');
        @rmdir($this->root.'/src');
        @rmdir($this->root);
    }

    public function testEnvelopingIsExemptFromBehavioralUiTooling(): void
    {
        $result = (new Canon041BehavioralUiTestToolingRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
        self::assertStringContainsString('Enveloping', $result->message);
    }

    public function testEnvelopingIsExemptFromBehavioralUiCoverage(): void
    {
        $result = (new Canon042BehavioralUiCoverageRule())->check(new GateRuleContext($this->root));

        self::assertSame('skipped', $result->status);
        self::assertStringContainsString('Enveloping', $result->message);
    }
}
