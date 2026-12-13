<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use App\Gating\Registry\GateRuleRegistry;
use App\Gating\Rule\Canon\Common\Canon011NoSilentFailureRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class Canon011NoSilentFailureRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon011-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/src/app', 0700, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testExistingPhpResultsAndOptInRemainStable(): void
    {
        file_put_contents($this->root.'/src/app/example.py', "try:\n    operation()\nexcept Exception:\n    pass\n");
        $result = (new Canon011NoSilentFailureRule())->check(new GateRuleContext($this->root));
        self::assertSame('passed', $result->status);
        self::assertSame('No known silent-failure patterns were detected.', $result->message);
        file_put_contents($this->root.'/src/example.php', '<?php try { operation(); } catch (Exception $error) {}');
        $result = (new Canon011NoSilentFailureRule())->check(new GateRuleContext($this->root));
        self::assertSame('failed', $result->status);
        self::assertSame(['src/example.php contains an empty catch block.'], $result->evidence);
    }

    public function testInertPythonHandlerFailsWithLocation(): void
    {
        $result = $this->scan("try:\n    operation()\nexcept Exception:\n    # explanation alone does not handle failure\n    pass\n");
        self::assertSame('failed', $result->status);
        self::assertSame('canon.011.no_silent_failure', $result->rule);
        self::assertSame(['src/app/example.py:3 contains an inert Python exception handler.'], $result->evidence);
    }

    public function testEmptyFallbackWarnsForReview(): void
    {
        $result = $this->scan("def load():\n    try:\n        return operation()\n    except Exception:\n        return None\n");
        self::assertSame('warning', $result->status);
        self::assertSame('warning', $result->severity);
        self::assertStringContainsString('src/app/example.py:4', $result->evidence[0]);
    }

    public function testPropagationPassesWithoutExecutingSource(): void
    {
        $result = $this->scan("raise RuntimeError('must not execute')\ntry:\n    operation()\nexcept Exception:\n    raise\n");
        self::assertSame('passed', $result->status);
        self::assertStringContainsString('1 declared Python source file(s)', $result->message);
    }

    public function testParseFailureIsNotGreen(): void
    {
        $result = $this->scan("def invalid(:\n");
        self::assertSame('failed', $result->status);
        self::assertStringContainsString('Cannot parse src/app/example.py', $result->evidence[0]);
    }

    public function testMissingEmptyAndEscapingRootsFailClosed(): void
    {
        foreach ([[], ['missing'], ['src/app'], ['../outside'], 'src/app', null] as $roots) {
            self::assertSame('failed', $this->rule($roots)->status);
        }
    }

    public function testCombinedPhpAndPythonFailurePreservesEvidence(): void
    {
        file_put_contents($this->root.'/src/example.php', '<?php try { operation(); } catch (Exception $error) {}');
        $result = $this->scan("try:\n    operation()\nexcept Exception:\n    ...\n");
        self::assertSame('failed', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testOnlyOneRegisteredCanon011Rule(): void
    {
        $rules = (new GateRuleRegistry())->only(['canon.011.no_silent_failure']);
        self::assertCount(1, $rules);
        self::assertInstanceOf(Canon011NoSilentFailureRule::class, $rules[0]);
    }

    private function scan(string $source): GateRuleResult
    {
        file_put_contents($this->root.'/src/app/example.py', $source);

        return $this->rule(['src/app']);
    }

    private function rule(mixed $roots): GateRuleResult
    {
        return (new Canon011NoSilentFailureRule())->check(new GateRuleContext($this->root, [
            'component' => ['python_source_roots' => $roots],
        ]));
    }
}
