<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Console;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

final class GateEntrypointTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-entrypoint-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/package/bin', 0700, true);
        copy(dirname(__DIR__, 3).'/bin/gating', $this->root.'/package/bin/gating');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testComposerProxyUsesConsumerAutoloaderWithoutNestedVendor(): void
    {
        $proxy = $this->root.'/proxy.php';
        $autoload = dirname(__DIR__, 3).'/vendor/autoload.php';
        $entry = $this->root.'/package/bin/gating';
        file_put_contents($proxy, '<?php $GLOBALS["_composer_autoload_path"] = '.var_export($autoload, true).'; require '.var_export($entry, true).';');
        self::assertFileDoesNotExist($this->root.'/package/vendor/autoload.php');

        $process = new Process([PHP_BINARY, $proxy, '--version'], $this->root);
        $process->mustRun();
        self::assertStringContainsString('Gating Gate', $process->getOutput());
        self::assertSame('', $process->getErrorOutput());
    }

    public function testCheckoutEntryPointStillUsesLocalAutoloader(): void
    {
        $process = new Process([PHP_BINARY, dirname(__DIR__, 3).'/bin/gating', '--version'], $this->root);
        $process->mustRun();
        self::assertStringContainsString('Gating Gate', $process->getOutput());
    }

    public function testMissingAutoloaderFailsWithUsageExitCode(): void
    {
        $process = new Process([PHP_BINARY, $this->root.'/package/bin/gating', '--version'], $this->root);
        self::assertSame(2, $process->run());
        self::assertStringContainsString('requires an installed Composer autoloader', $process->getErrorOutput());
    }
}
