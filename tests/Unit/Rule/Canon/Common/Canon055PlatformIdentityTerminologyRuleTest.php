<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon\Common;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\Common\Canon055PlatformIdentityTerminologyRule;
use PHPUnit\Framework\TestCase;

final class Canon055PlatformIdentityTerminologyRuleTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-canon055-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testPlatformLevelConsumerNameFails(): void
    {
        file_put_contents($this->root.'/README.md', "# SmartResponsor Platform\n");

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('README.md:1', implode(' | ', $result->evidence));
    }

    public function testSpacedConsumerAliasesFail(): void
    {
        file_put_contents(
            $this->root.'/README.md',
            "Smart Responder architecture owns shared services.\nSmart Responsor repositories use this canon.\n",
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertCount(2, $result->evidence);
    }

    public function testExplicitConsumerContextPasses(): void
    {
        file_put_contents(
            $this->root.'/README.md',
            "SmartResponsor is a chat consumer of the multi-domain SaaS platform.\n",
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testMachineComposerVendorDoesNotFail(): void
    {
        file_put_contents(
            $this->root.'/composer.json',
            json_encode([
                'name' => 'smartresponsor/example',
                'description' => 'Example platform component.',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testHumanFacingComposerDescriptionFails(): void
    {
        file_put_contents(
            $this->root.'/composer.json',
            json_encode([
                'name' => 'smartresponsor/example',
                'description' => 'Shared tooling for SmartResponsor repositories.',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('failed', $result->status);
        self::assertStringContainsString('composer.json:description', implode(' | ', $result->evidence));
    }

    public function testHistoricalAndNormativeDefinitionFilesAreExcluded(): void
    {
        file_put_contents($this->root.'/CHANGELOG.md', "Renamed SmartResponsor platform wording.\n");
        mkdir($this->root.'/.canonization/Governance/Architecture/Rule/Common', 0777, true);
        file_put_contents(
            $this->root.'/.canonization/Governance/Architecture/Rule/Common/Canon055PlatformIdentityTerminologyRule.md',
            "SmartResponsor is one of the aliases defined by this rule.\n",
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testGeneratedConsumerGatingArtifactDocumentationIsExcluded(): void
    {
        mkdir($this->root.'/.gating/docs', 0777, true);
        file_put_contents(
            $this->root.'/.gating/docs/generated.md',
            "SmartResponsor platform wording copied from an installed Gating artifact.\n",
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testGeneratedVarDocumentationIsExcluded(): void
    {
        mkdir($this->root.'/var/embedded-gating-owner-copy/docs', 0777, true);
        file_put_contents(
            $this->root.'/var/embedded-gating-owner-copy/docs/generated.md',
            "# SmartResponsor Platform\n",
        );

        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));

        self::assertSame('passed', $result->status);
    }

    public function testExcludedDirectoryIsNotTraversedWhenUnreadable(): void
    {
        $directory = $this->root.'/var/preservation/private';
        mkdir($directory, 0777, true);
        file_put_contents($directory.'/historical.md', "# SmartResponsor Platform\n");
        chmod($directory, 0000);
        try {
            $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));
            self::assertSame('passed', $result->status);
        } finally {
            chmod($directory, 0700);
        }
    }

    public function testMachineLocatorsInDocumentationPassWithoutConsumerProse(): void
    {
        file_put_contents($this->root.'/README.md',
            "Endpoint: `https://console-mcp.smartresponsor.com/mcp`\nRepository: smartresponsor/console-mcp\nSigner: dev@smartresponsor.com\nHost: console-mcp.smartresponsor.com\n");
        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));
        self::assertSame('passed', $result->status);
    }

    public function testMachineLocatorCannotHidePlatformBrandingOnSameLine(): void
    {
        file_put_contents($this->root.'/README.md',
            "SmartResponsor platform at https://console-mcp.smartresponsor.com\n");
        $result = (new Canon055PlatformIdentityTerminologyRule())->check(new GateRuleContext($this->root));
        self::assertSame('failed', $result->status);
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
