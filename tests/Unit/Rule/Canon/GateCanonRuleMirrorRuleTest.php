<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Rule\Canon\GateCanonRuleMirrorRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class GateCanonRuleMirrorRuleTest extends TestCase
{
    private string $root;
    private string $canon;
    private string $gating;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/gating-mirror-'.bin2hex(random_bytes(8));
        $this->canon = $this->root.'/canonizating/.canonization/Governance/Architecture/Rule';
        $this->gating = $this->root.'/gating';
        foreach (['Common', 'PHP'] as $profile) {
            mkdir($this->canon.'/'.$profile, 0777, true);
            mkdir($this->gating.'/src/Rule/Canon/'.$profile, 0777, true);
        }
        $this->pair('Common', 'Canon010ProbeRule');
        $this->pair('PHP', 'Canon011ProbeRule');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testProfiledMirrorAndAdditionalProjectionPass(): void
    {
        $this->executable('Common', 'Canon010ProbeSpecializedRule');
        self::assertSame('passed', $this->mirrorStatus());
    }

    public function testDuplicateNormativeIdFails(): void
    {
        $this->pair('PHP', 'Canon010AnotherRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testMisplacedProjectionFails(): void
    {
        $this->executable('PHP', 'Canon010ProbeSpecializedRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testMissingPrimaryMirrorFails(): void
    {
        unlink($this->gating.'/src/Rule/Canon/Common/Canon010ProbeRule.php');
        $this->executable('Common', 'Canon010ProbeSpecializedRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testEmptyProfileFailsEvenWhenBothInventoriesAgree(): void
    {
        unlink($this->gating.'/src/Rule/Canon/Common/Canon010ProbeRule.php');
        unlink($this->canon.'/Common/Canon010ProbeRule.md');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testMissingSiblingFailsForOwner(): void
    {
        new Filesystem()->remove($this->canon);
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testMixedFlatAndProfiledLayoutFails(): void
    {
        file_put_contents($this->canon.'/Canon012FlatRule.md', $this->contract());
        file_put_contents($this->gating.'/src/Rule/Canon/Canon012FlatRule.php', '<?php');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testAdditionalLanguageAndRuntimeProfilesPassWithoutEmptyProfiles(): void
    {
        foreach (['Python', 'TypeScript', 'JavaScript', 'NodeJS'] as $index => $profile) {
            $this->createProfile($profile);
            $this->pair($profile, sprintf('Canon%03dProbeRule', 70 + $index));
        }
        self::assertSame('passed', $this->mirrorStatus());
    }

    public function testSingleAdditionalProfilePassesWithoutOtherOptionalProfiles(): void
    {
        $this->createProfile('Python');
        $this->pair('Python', 'Canon070ProbeRule');
        self::assertSame('passed', $this->mirrorStatus());
    }

    public function testUnknownOrDeferredProfileFails(): void
    {
        foreach (['Rust', 'Unknown'] as $profile) {
            $this->createProfile($profile);
            $this->pair($profile, 'Canon070ProbeRule');
            self::assertSame('failed', $this->mirrorStatus());
            new Filesystem()->remove([$this->canon.'/'.$profile, $this->gating.'/src/Rule/Canon/'.$profile]);
        }
    }

    public function testDuplicateIdentityAcrossLanguagesFails(): void
    {
        $this->createProfile('Python');
        $this->createProfile('TypeScript');
        $this->pair('Python', 'Canon070ProbeRule');
        $this->pair('TypeScript', 'Canon070OtherRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testCrossProfileProjectionFails(): void
    {
        $this->createProfile('Python');
        $this->executable('Python', 'Canon010PythonProbeRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testSharedCanonWithIndependentStackRulesPasses(): void
    {
        $this->createProfile('Python');
        file_put_contents($this->canon.'/Common/Canon012SharedRule.md', str_replace('evidence_contract:', "evidence_contract:\n  gating_profiles: [PHP, Python]", $this->contract()));
        $this->executable('PHP', 'Canon012SharedRule');
        $this->executable('Python', 'Canon012SharedRule');
        self::assertSame('passed', $this->mirrorStatus());
        unlink($this->gating.'/src/Rule/Canon/Python/Canon012SharedRule.php');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testSharedCanonRejectsUndeclaredStackAndCompositeRule(): void
    {
        $this->createProfile('Python');
        file_put_contents($this->canon.'/Common/Canon012SharedRule.md', str_replace('evidence_contract:', "evidence_contract:\n  gating_profiles: [PHP, Python]", $this->contract()));
        $this->executable('PHP', 'Canon012SharedRule');
        $this->executable('Python', 'Canon012SharedRule');
        $this->executable('Common', 'Canon012SharedRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testInvalidIndependentProfilesFail(): void
    {
        foreach (['[]', '[PHP, PHP]', '[Common]', '[Rust]', '[42]', 'PHP'] as $declaration) {
            file_put_contents($this->canon.'/Common/Canon010ProbeRule.md', str_replace('evidence_contract:', "evidence_contract:\n  gating_profiles: ".$declaration, $this->contract()));
            self::assertSame('failed', $this->mirrorStatus());
        }
    }

    public function testExplicitPendingCoveragePreservesNormativeIdentityAndReportsGap(): void
    {
        file_put_contents($this->canon.'/PHP/Canon012PendingRule.md', $this->pendingContract());
        $result = new GateCanonRuleMirrorRule()->check(new GateRuleContext($this->gating));
        self::assertSame('passed', $result->status);
        self::assertStringContainsString('3 active Canonization rules; 2 with Gating mirrors, 1 with explicitly pending', $result->message);
        self::assertSame(['Canon012 remains normative; deterministic Gating coverage pending.'], $result->evidence);
    }

    public function testPendingCoverageDoesNotAdmitUnexpectedExecutable(): void
    {
        file_put_contents($this->canon.'/PHP/Canon012PendingRule.md', $this->pendingContract());
        $this->executable('PHP', 'Canon012PendingRule');
        self::assertSame('failed', $this->mirrorStatus());
    }

    public function testPendingCoverageRejectsInvalidMetadata(): void
    {
        foreach ([
            str_replace('pending', 'passed', $this->pendingContract()),
            str_replace('[php-review]', '[]', $this->pendingContract()),
            str_replace('[php-review]', '[php-review, php-review]', $this->pendingContract()),
            str_replace('[php-review]', '[42]', $this->pendingContract()),
            str_replace('  inspection_analyzers:', "  gating_profiles: [PHP]\n  inspection_analyzers:", $this->pendingContract()),
            str_replace('reasoning: candidates_only', 'reasoning: none', $this->pendingContract()),
            str_replace("  gating_coverage: pending\n", '', $this->pendingContract()),
        ] as $invalid) {
            file_put_contents($this->canon.'/PHP/Canon012PendingRule.md', $invalid);
            self::assertSame('failed', $this->mirrorStatus());
        }
    }

    public function testPendingCoverageCannotDuplicateNormativeIdentity(): void
    {
        file_put_contents($this->canon.'/PHP/Canon010PendingRule.md', $this->pendingContract());
        self::assertSame('failed', $this->mirrorStatus());
    }

    private function pendingContract(): string
    {
        return str_replace(
            ['evidence_contract:', 'reasoning: none'],
            ["evidence_contract:\n  gating_coverage: pending\n  inspection_analyzers: [php-review]", 'reasoning: candidates_only'],
            $this->contract(),
        );
    }

    private function createProfile(string $profile): void
    {
        mkdir($this->canon.'/'.$profile, 0777, true);
        mkdir($this->gating.'/src/Rule/Canon/'.$profile, 0777, true);
    }

    private function pair(string $profile, string $name): void
    {
        file_put_contents($this->canon.'/'.$profile.'/'.$name.'.md', $this->contract());
        $this->executable($profile, $name);
    }

    private function executable(string $profile, string $name): void
    {
        file_put_contents($this->gating.'/src/Rule/Canon/'.$profile.'/'.$name.'.php', '<?php');
    }

    private function mirrorStatus(): string
    {
        return (new GateCanonRuleMirrorRule())->check(new GateRuleContext($this->gating))->status;
    }

    private function contract(): string
    {
        return <<<'MARKDOWN'
## Evidence Contract
```yaml
evidence_contract:
  coverage: "fixture"
  extraction: [path]
  body_read: prohibited
  reasoning: none
  escalation: [parse_failure]
  executable_evidence: ["fixture"]
```
MARKDOWN;
    }
}
