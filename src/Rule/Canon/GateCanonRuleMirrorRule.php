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
    /** @var list<string> */
    private const array ALLOWED_PROFILES = ['.', 'Common', 'PHP', 'Python', 'TypeScript', 'JavaScript', 'NodeJS'];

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
        $gatingRoot = $context->targetPath.'/src/Rule/Canon';
        $ownerManifest = $context->targetPath.'/composer.json';
        $owner = is_file($ownerManifest) ? json_decode((string) file_get_contents($ownerManifest), true) : null;
        if (!is_dir($gatingRoot)) {
            return is_array($owner) && 'gating/gate' === ($owner['name'] ?? null)
                ? $this->result('failed', 'Gating owner has no executable canon root.')
                : $this->result('skipped', 'Target does not own executable Canon rules.');
        }

        $roots = [];
        foreach (['Canonization', 'canonizating'] as $name) {
            $root = realpath(dirname($context->targetPath).'/'.$name.'/.canonization/Governance/Architecture/Rule');
            if (false !== $root && is_dir($root)) {
                $roots[$root] = true;
            }
        }
        if (1 !== count($roots)) {
            return $this->result('failed', 'Exactly one Canonization sibling rule root must be available.');
        }

        $hits = [];
        $documents = $this->rulePaths((string) array_key_first($roots), 'md', $hits);
        $executables = $this->rulePaths($gatingRoot, 'php', $hits);
        $documentCanonIds = [];
        $pendingCoverage = [];
        $mirrors = [];
        foreach (array_keys($executables) as $key) {
            $mirrors[$key] = true;
        }
        foreach ($documents as $key => $document) {
            $base = basename($document, '.md');
            $id = substr($base, 0, 8);
            $profile = dirname($key);
            if (isset($documentCanonIds[$id])) {
                $hits[] = $id.' has more than one normative Canonization rule document.';
            }
            $documentCanonIds[$id] = [$profile];
            $contents = file_get_contents($document);
            if (false === $contents) {
                $hits[] = $base.'.md could not be read for its Evidence Contract.';
                continue;
            }
            $contract = $this->parseEvidenceContract($base, $contents, $hits);
            if (null !== $contract) {
                array_push($hits, ...$this->evidenceContractHits($base, $contract));
                if (array_key_exists('gating_coverage', $contract) || array_key_exists('inspection_analyzers', $contract)) {
                    $analyzers = $contract['inspection_analyzers'] ?? null;
                    if ('pending' !== ($contract['gating_coverage'] ?? null)
                        || array_key_exists('gating_profiles', $contract)
                        || !$this->validInspectionAnalyzers($analyzers)
                        || 'candidates_only' !== ($contract['reasoning'] ?? null)) {
                        $hits[] = $base.'.md declares invalid pending Gating coverage.';
                    } else {
                        $documentCanonIds[$id] = [];
                        $pendingCoverage[] = $id;
                    }
                } elseif (array_key_exists('gating_profiles', $contract)) {
                    $declared = $contract['gating_profiles'];
                    if ('Common' !== $profile || !is_array($declared) || !array_is_list($declared) || [] === $declared
                        || !array_all($declared, static fn (mixed $item): bool => is_string($item) && in_array($item, ['PHP', 'Python', 'TypeScript', 'JavaScript', 'NodeJS'], true))
                        || count(array_unique($declared)) !== count($declared)) {
                        $hits[] = $base.'.md declares invalid independent Gating profiles.';
                    } else {
                        $documentCanonIds[$id] = $declared;
                    }
                }
            }
            foreach ($documentCanonIds[$id] as $implementationProfile) {
                $mirrorKey = ('.' === $implementationProfile ? '' : $implementationProfile.'/').$base;
                if (!isset($mirrors[$mirrorKey])) {
                    $hits[] = $key.'.md has no mirrored '.$mirrorKey.'.php';
                }
            }
        }
        foreach ($executables as $key => $path) {
            $id = substr(basename($path), 0, 8);
            if (!isset($documentCanonIds[$id])) {
                $hits[] = basename($path).' claims '.$id.' without a normative Canonization rule document.';
            } elseif (!in_array(dirname($key), $documentCanonIds[$id], true)) {
                $hits[] = $key.' is outside the Gating profiles declared by its normative rule.';
            }
        }
        if ([] === $documents || [] === $executables) {
            $hits[] = 'CanonNNN rule inventory is empty.';
        }
        if ([] !== $hits) {
            return $this->result('failed', 'Canonization/Gating mirror contract is incomplete.', $hits);
        }

        if ([] !== $pendingCoverage) {
            sort($pendingCoverage);

            return $this->result('passed', sprintf(
                'Structural mirror valid: %d active Canonization rules; %d with Gating mirrors, %d with explicitly pending deterministic coverage. Not a platform compliance certificate.',
                count($documents),
                count($documents) - count($pendingCoverage),
                count($pendingCoverage),
            ), array_map(static fn (string $id): string => $id.' remains normative; deterministic Gating coverage pending.', $pendingCoverage));
        }

        return $this->result('passed', sprintf('%d Canonization rule(s) have mirrored Gating PHP rules and structurally valid Evidence Contracts.', count($documents)));
    }

    /** Validates explicit analyzer identifiers; this is structural metadata, not analyzer qualification. */
    private function validInspectionAnalyzers(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value) || [] === $value) {
            return false;
        }
        foreach ($value as $analyzer) {
            if (!is_string($analyzer) || 1 !== preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)+$/D', $analyzer)) {
                return false;
            }
        }

        return count(array_unique($value)) === count($value);
    }

    /**
     * @param list<string> $hits
     *
     * @return array<string, string>
     */
    private function rulePaths(string $root, string $extension, array &$hits): array
    {
        $paths = [];
        $profiles = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $extension !== $file->getExtension() || !str_starts_with($file->getFilename(), 'Canon')) {
                continue;
            }
            $base = $file->getBasename('.'.$extension);
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $profile = dirname($relative);
            if (1 !== preg_match('/^Canon\d{3}[A-Z][A-Za-z0-9]*Rule$/', $base) || !in_array($profile, self::ALLOWED_PROFILES, true)) {
                $hits[] = $relative.' violates CanonNNN naming or supported profile placement.';
                continue;
            }
            $key = ('.' === $profile ? '' : $profile.'/').$base;
            $paths[$key] = $file->getPathname();
            $profiles[$profile] = true;
        }
        if (isset($profiles['.']) && count($profiles) > 1) {
            $hits[] = $extension.' rules mix legacy flat and profiled layouts.';
        }
        if (!isset($profiles['.']) && (!isset($profiles['Common']) || !isset($profiles['PHP']))) {
            $hits[] = $extension.' profiled rule inventory requires non-empty Common and PHP profiles.';
        }
        ksort($paths);

        return $paths;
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
}
