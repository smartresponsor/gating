<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Composer\GateComposerPlatformRule;
use PHPUnit\Framework\TestCase;

final class ComposerIdentityMarkerTest extends TestCase
{
    public function testNodeMarkerSkipsButPhpSourceAndRequirementsStillEnforcePlatform(): void
    {
        $root = sys_get_temp_dir().'/gating-node-marker-'.bin2hex(random_bytes(8));
        mkdir($root);
        try {
            file_put_contents($root.'/package.json', '{"engines":{"node":">=22"}}');
            file_put_contents($root.'/composer.json', '{"name":"example/marker","description":"Repository marker","license":"proprietary"}');
            file_put_contents($root.'/.php-cs-fixer.dist.php', '<?php return [];');
            $rule = new GateComposerPlatformRule();
            self::assertSame('skipped', $rule->check(new GateRuleContext($root))->status);
            file_put_contents($root.'/package.json', '{"devDependencies":{"@types/node":"^22"}}');
            self::assertSame('skipped', $rule->check(new GateRuleContext($root))->status);
            mkdir($root.'/src');
            file_put_contents($root.'/src/Runtime.php', '<?php echo "runtime";');
            self::assertSame('failed', $rule->check(new GateRuleContext($root))->status);
            unlink($root.'/src/Runtime.php');
            rmdir($root.'/src');
            file_put_contents($root.'/composer.json', '{"name":"example/marker","require":{}}');
            self::assertSame('failed', $rule->check(new GateRuleContext($root))->status);
            file_put_contents($root.'/composer.json', '{"name":"example/marker","require":{"php":"^8.4"}}');
            self::assertSame('passed', $rule->check(new GateRuleContext($root))->status);
            unlink($root.'/package.json');
            file_put_contents($root.'/composer.json', '{"name":"example/marker"}');
            self::assertSame('failed', $rule->check(new GateRuleContext($root))->status);
        } finally {
            foreach (['.php-cs-fixer.dist.php', 'composer.json', 'package.json'] as $name) {
                if (is_file($root.'/'.$name)) {
                    unlink($root.'/'.$name);
                }
            }
            if (is_file($root.'/src/Runtime.php')) {
                unlink($root.'/src/Runtime.php');
            }
            if (is_dir($root.'/src')) {
                rmdir($root.'/src');
            }
            rmdir($root);
        }
    }
}
