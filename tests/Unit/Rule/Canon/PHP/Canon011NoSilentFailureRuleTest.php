<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\PHP;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\PHP\Canon011NoSilentFailureRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon011NoSilentFailureRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon011-php-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testPhpRuleIgnoresPythonAndPreservesOriginalFindings(): void
    {
        file_put_contents($this->root.'/src/app/example.py', "try:\n    operation()\nexcept Exception:\n    pass\n");
        $result = (new Canon011NoSilentFailureRule())->check(new GateRuleContext($this->root, ['component' => ['python_source_roots' => ['src/app']]]));
        self::assertSame('passed', $result->status);
        self::assertSame('No known silent-failure patterns were detected.', $result->message);
        file_put_contents($this->root.'/src/example.php', '<?php try { operation(); } catch (Exception $error) {}');
        $result = (new Canon011NoSilentFailureRule())->check(new GateRuleContext($this->root, ['component' => ['python_source_roots' => ['src/app']]]));
        self::assertSame('failed', $result->status);
        self::assertSame(['src/example.php contains an empty catch block.'], $result->evidence);
    }
}
