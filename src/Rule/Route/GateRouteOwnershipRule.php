<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Rule\Route;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleInterface;
use App\Gating\Contract\GateRuleResult;

/** @deprecated Use GateRouteOwnerRootRule and GateRoutePathSegmentSeparationRule. */
final class GateRouteOwnershipRule implements GateRuleInterface
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'route.owner_token';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $owner = new GateRouteOwnerRootRule()->check($context);
        $segments = new GateRoutePathSegmentSeparationRule()->check($context);

        $evidence = array_merge($owner->evidence, $segments->evidence);
        if ('failed' === $owner->status || 'failed' === $segments->status) {
            return new GateRuleResult($this->id(), 'failed', 'Legacy combined route policy failed. Use route.owner_root and route.path_segment_separation.', $evidence);
        }
        if ('skipped' === $owner->status && 'skipped' === $segments->status) {
            return new GateRuleResult($this->id(), 'skipped', 'No applicable Symfony routes were discovered.');
        }

        return new GateRuleResult($this->id(), 'passed', 'Legacy combined route policy passed.');
    }
}
