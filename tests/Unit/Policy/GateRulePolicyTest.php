<?php

declare(strict_types=1);

namespace App\Gating\Tests\Unit\Policy;

use App\Gating\Contract\GateRuleResult;
use App\Gating\Policy\GateRulePolicy;
use PHPUnit\Framework\TestCase;

final class GateRulePolicyTest extends TestCase
{
    public function testExplicitCanonFailureCannotBeDemotedOrSuppressed(): void
    {
        foreach (['canon.004.subject_folder_placement', 'canon.004.python.subject_folder_placement', 'canon.004.typescript.subject_folder_placement', 'canon.004.javascript.subject_folder_placement', 'canon.mirror_contract'] as $id) {
            $result = new GateRuleResult($id, 'failed', 'Invariant violated.', ['src/Service/Operation']);
            foreach (['warning', 'info', 'error'] as $severity) {
                $policy = new GateRulePolicy($severity, [$id => $severity], [$id => ['*']]);
                self::assertSame([$result], $policy->apply([$result]));
            }
        }
    }

    public function testConfiguredDefaultCannotDemoteExplicitCanonFailure(): void
    {
        $result = new GateRuleResult('canon.019.python.no_alternative_layer_taxonomy', 'failed', 'Forbidden root.');
        self::assertSame([$result], new GateRulePolicy('info')->apply([$result]));
    }

    public function testLegacyAdvisoryEvidenceIsPreservedPendingTransfer(): void
    {
        $result = new GateRuleResult('canon.005.meaningful_namespace_tokens', 'failed', 'Review candidate.', ['candidate'], 'warning');
        $policy = new GateRulePolicy('warning');
        $effective = $policy->apply([$result])[0];
        self::assertSame('warning', $effective->status);
        self::assertSame($result->evidence, $effective->evidence);

        $advisory = new GateRuleResult('canon.009.python.component_host_boundary', 'warning', 'Review dynamic import.', ['candidate'], 'warning');
        self::assertSame('warning', $policy->apply([$advisory])[0]->status);
    }

    public function testOperationalPolicyAndNonApplicabilityAreNotChangedInThisPhase(): void
    {
        $release = new GateRuleResult('release.evidence_manifest', 'failed', 'Missing release evidence.');
        $policy = new GateRulePolicy('error', [$release->rule => 'warning']);
        self::assertSame('warning', $policy->apply([$release])[0]->status);

        $skipped = new GateRuleResult('canon.009.component_host_boundary', 'skipped', 'No configured vocabulary.');
        self::assertSame('skipped', $policy->apply([$skipped])[0]->status);
    }
}
