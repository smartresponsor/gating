<?php

declare(strict_types=1);

namespace App\Gating\Rule\Canon;

use App\Gating\Contract\GateRuleContext;
use App\Gating\Contract\GateRuleResult;
use Symfony\Component\Yaml\Yaml;

/**
 * Provides the canon rule mirror rule implementation used by the Gating runtime and rule execution flow.
 */
final class GateCanonRuleMirrorRule extends GateAbstractCanonRule
{
    /**
     * Returns the stable identifier used to register and report this Gating rule.
     */
    public function id(): string
    {
        return 'canon.mirror_contract';
    }

    /**
     * Evaluates the target repository against this rule and returns the structured Gating result.
     */
    public function check(GateRuleContext $context): GateRuleResult
    {
        $canonRoot = dirname($context->targetPath).'/Canonization/.canonization/Governance/Architecture/Rule';
        $gatingRoot = $context->targetPath.'/src/Rule/Canon';
        if (!is_dir($canonRoot) || !is_dir($gatingRoot)) {
            return $this->result('skipped', 'Canonization/Gating sibling mirror roots are not both available.');
        }

        $documents = glob($canonRoot.'/Canon*Rule.md') ?: [];
        $hits = [];
        $documentCanonIds = [];
        foreach ($documents as $document) {
            $this->inspectDocument($document, $gatingRoot, $documentCanonIds, $hits);
        }

        array_push($hits, ...$this->executableMirrorHits($gatingRoot, $documentCanonIds));
        if ([] !== $hits) {
            return $this->result('failed', 'Canonization/Gating mirror contract is incomplete.', $hits);
        }

        return [] === $documents
            ? $this->result('skipped', 'No CanonNNN rule documents found.')
            : $this->result('passed', sprintf('%d Canonization rule(s) have mirrored Gating PHP rules and structurally valid Evidence Contracts.', count($documents)));
    }

    /**
     * @param array<string, true> $documentCanonIds
     * @param list<string>        $hits
     */
    private function inspectDocument(string $document, string $gatingRoot, array &$documentCanonIds, array &$hits): void
    {
        $base = basename($document, '.md');
        if (1 !== preg_match('/^Canon\d{3}[A-Z][A-Za-z0-9]*Rule$/', $base)) {
            $hits[] = basename($document).' violates CanonNNN<SemanticName>Rule naming.';

            return;
        }

        $documentCanonIds[substr($base, 0, 8)] = true;
        if (!is_file($gatingRoot.'/'.$base.'.php')) {
            $hits[] = $base.'.md has no mirrored '.$base.'.php';
        }

        $contents = file_get_contents($document);
        if (false === $contents) {
            $hits[] = $base.'.md could not be read for its Evidence Contract.';

            return;
        }

        $contract = $this->parseEvidenceContract($base, $contents, $hits);
        if (null === $contract) {
            return;
        }

        array_push($hits, ...$this->evidenceContractHits($base, $contract));
    }

    /**
     * @param list<string> $hits
     *
     * @return array<string, mixed>|null
     */
    private function parseEvidenceContract(string $base, string $contents, array &$hits): ?array
    {
        if (1 !== preg_match_all('/^## Evidence Contract\s*\R\`\`\`yaml\s*\R(.*?)\R\`\`\`/ms', $contents, $matches)) {
            $hits[] = $base.'.md must contain exactly one inline YAML Evidence Contract.';

            return null;
        }

        try {
            $parsed = Yaml::parse($matches[1][0]);
        } catch (\Throwable $exception) {
            $hits[] = $base.'.md Evidence Contract YAML is invalid: '.$exception->getMessage();

            return null;
        }

        $contract = is_array($parsed) ? ($parsed['evidence_contract'] ?? null) : null;
        if (!is_array($contract)) {
            $hits[] = $base.'.md Evidence Contract must define evidence_contract metadata.';

            return null;
        }

        return $contract;
    }

    /**
     * @param array<string, mixed> $contract
     *
     * @return list<string>
     */
    private function evidenceContractHits(string $base, array $contract): array
    {
        $hits = [];
        foreach (['coverage', 'extraction', 'body_read', 'reasoning', 'escalation', 'executable_evidence'] as $field) {
            if (!array_key_exists($field, $contract)) {
                $hits[] = $base.'.md Evidence Contract is missing '.$field.'.';
            }
        }

        if (isset($contract['coverage']) && (!is_string($contract['coverage']) || '' === trim($contract['coverage']))) {
            $hits[] = $base.'.md Evidence Contract coverage must be a non-empty string.';
        }

        foreach (['extraction', 'escalation', 'executable_evidence'] as $field) {
            if (isset($contract[$field]) && !is_array($contract[$field])) {
                $hits[] = $base.'.md Evidence Contract '.$field.' must be a list.';
            }
        }

        foreach (['body_read', 'reasoning'] as $field) {
            if (isset($contract[$field]) && (!is_string($contract[$field]) || '' === trim($contract[$field]))) {
                $hits[] = $base.'.md Evidence Contract '.$field.' must be a non-empty mode string.';
            }
        }

        return $hits;
    }

    /**
     * @param array<string, true> $documentCanonIds
     *
     * @return list<string>
     */
    private function executableMirrorHits(string $gatingRoot, array $documentCanonIds): array
    {
        $hits = [];
        foreach (glob($gatingRoot.'/Canon*Rule.php') ?: [] as $executableRule) {
            $base = basename($executableRule, '.php');
            if (1 !== preg_match('/^(Canon\\d{3})[A-Z][A-Za-z0-9]*Rule$/', $base, $matches)) {
                $hits[] = basename($executableRule).' violates CanonNNN<SemanticName>Rule naming.';
                continue;
            }

            if (!isset($documentCanonIds[$matches[1]])) {
                $hits[] = $base.'.php claims '.$matches[1].' without a normative Canonization rule document.';
            }
        }

        return $hits;
    }
}
