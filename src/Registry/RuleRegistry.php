<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace Gating\Gate\Registry;

use Gating\Gate\Contract\RuleInterface;
use Gating\Gate\Rule\Canon\Canon000ComponentPrefixRule;
use Gating\Gate\Rule\Canon\Canon001TechnicalRoleFirstRule;
use Gating\Gate\Rule\Canon\Canon002InterfaceTreeMirrorsImplementationRule;
use Gating\Gate\Rule\Canon\Canon003DtoIsExplicitRule;
use Gating\Gate\Rule\Canon\Canon004SubjectFolderPlacementRule;
use Gating\Gate\Rule\Canon\Canon005MeaningfulNamespaceTokensRule;
use Gating\Gate\Rule\Canon\Canon006OneDominantTechnicalRoleRule;
use Gating\Gate\Rule\Canon\Canon007Psr4IdentityRule;
use Gating\Gate\Rule\Canon\Canon008ComposerDependencyIntegrityRule;
use Gating\Gate\Rule\Canon\Canon009ComponentHostBoundaryRule;
use Gating\Gate\Rule\Canon\Canon010ArchitectureMigrationCompletenessRule;
use Gating\Gate\Rule\Canon\Canon011NoSilentFailureRule;
use Gating\Gate\Rule\Canon\Canon012TypedBoundaryContractRule;
use Gating\Gate\Rule\Canon\Canon013NoPlaceholderProductionLogicRule;
use Gating\Gate\Rule\Canon\Canon014ExecutableResponsibilityRule;
use Gating\Gate\Rule\Canon\Canon015NoToolingArchitectureLeakRule;
use Gating\Gate\Rule\Canon\Canon016ExplicitCompatibilityLifecycleRule;
use Gating\Gate\Rule\Canon\Canon017DocumentationMatchesRuntimeRule;
use Gating\Gate\Rule\Canon\Canon018ComposerIdentityMappingRule;
use Gating\Gate\Rule\Canon\Canon019NoAlternativeLayerTaxonomyRule;
use Gating\Gate\Rule\Canon\Canon020TypedSymfonyRoleRootRule;
use Gating\Gate\Rule\Canon\Canon021CrudingOwnsGenericCrudRule;
use Gating\Gate\Rule\Canon\Canon022StandaloneApplicationDependencyBaselineRule;
use Gating\Gate\Rule\Canon\Canon023DevelopmentComposerSymlinkRule;
use Gating\Gate\Rule\Canon\Canon024ProductionComposerBundleRule;
use Gating\Gate\Rule\Canon\Canon025ComponentDualRuntimeModeRule;
use Gating\Gate\Rule\Canon\Canon026PlatformVersionBaselineRule;
use Gating\Gate\Rule\Canon\Canon027DatabaseEngineBaselineRule;
use Gating\Gate\Rule\Canon\Canon028DualDoctrineConnectionRule;
use Gating\Gate\Rule\Canon\Canon029MandatoryPhpQualityToolingRule;
use Gating\Gate\Rule\Canon\Canon030DoctrineSchemaParityRule;
use Gating\Gate\Rule\Canon\Canon031PhpDocCoverageRule;
use Gating\Gate\Rule\Canon\Canon032BundleRegistrationRule;
use Gating\Gate\Rule\Canon\Canon033ComposerManifestIdentityParityRule;
use Gating\Gate\Rule\Canon\Canon034GitignoreBaselineRule;
use Gating\Gate\Rule\Canon\Canon035SymfonyContainerReuseRule;
use Gating\Gate\Rule\Canon\Canon036DocumentationProducerOwnershipRule;
use Gating\Gate\Rule\Canon\Canon037GeneratedReferenceArtifactRule;
use Gating\Gate\Rule\Canon\Canon038ConfigYamlSubjectPrefixRule;
use Gating\Gate\Rule\Canon\Canon039PhpTestToolingRule;
use Gating\Gate\Rule\Canon\Canon040PhpTestCoverageRule;
use Gating\Gate\Rule\Canon\Canon041BehavioralUiTestToolingRule;
use Gating\Gate\Rule\Canon\Canon042BehavioralUiCoverageRule;
use Gating\Gate\Rule\Canon\Canon043DevelopmentComposerDependencyVersionRule;
use Gating\Gate\Rule\Canon\Canon044ObjectingSystemFieldNamingRule;
use Gating\Gate\Rule\Canon\Canon045RepositoryOwnsDoctrineManagerRule;
use Gating\Gate\Rule\Canon\Canon046EntityDoesNotCrossAsyncBoundaryRule;
use Gating\Gate\Rule\Canon\Canon047EntityHasNoOrchestrationDependencyRule;
use Gating\Gate\Rule\Canon\Canon048NoRuntimeContainerAccessRule;
use Gating\Gate\Rule\Canon\Canon049RepositoryHasNoOrchestrationDependencyRule;
use Gating\Gate\Rule\Canon\CanonRuleMirrorRule;
use Gating\Gate\Rule\Composer\ComposerPlatformRule;
use Gating\Gate\Rule\Database\DatabaseTablePrefixRule;
use Gating\Gate\Rule\Documentation\DocblockPreservationRule;
use Gating\Gate\Rule\Inventory\ComponentInventoryRule;
use Gating\Gate\Rule\Layer\TypedLayerRule;
use Gating\Gate\Rule\Mirror\ServiceInterfaceMirrorRule;
use Gating\Gate\Rule\Mutation\MutationSafetyRule;
use Gating\Gate\Rule\Namespace\NamespaceProfileRule;
use Gating\Gate\Rule\Profile\ProfileContractRule;
use Gating\Gate\Rule\Release\ReleaseEvidenceRule;
use Gating\Gate\Rule\Route\RouteOwnerRootRule;
use Gating\Gate\Rule\Route\RoutePathSegmentSeparationRule;
use Gating\Gate\Rule\Security\SecretLeakRule;
use Gating\Gate\Rule\Structure\ForbiddenArchitectureRule;

/**
 * Provides the rule registry implementation used by the Gating runtime and rule execution flow.
 */
final readonly class RuleRegistry
{
    /** @return list<RuleInterface> */
    public function all(): array
    {
        return [
            new Canon000ComponentPrefixRule(), new Canon001TechnicalRoleFirstRule(), new Canon002InterfaceTreeMirrorsImplementationRule(),
            new Canon003DtoIsExplicitRule(), new Canon004SubjectFolderPlacementRule(), new Canon005MeaningfulNamespaceTokensRule(),
            new Canon006OneDominantTechnicalRoleRule(), new Canon007Psr4IdentityRule(), new Canon008ComposerDependencyIntegrityRule(),
            new Canon009ComponentHostBoundaryRule(), new Canon010ArchitectureMigrationCompletenessRule(), new Canon011NoSilentFailureRule(),
            new Canon012TypedBoundaryContractRule(), new Canon013NoPlaceholderProductionLogicRule(), new Canon014ExecutableResponsibilityRule(),
            new Canon015NoToolingArchitectureLeakRule(), new Canon016ExplicitCompatibilityLifecycleRule(), new Canon017DocumentationMatchesRuntimeRule(),
            new Canon018ComposerIdentityMappingRule(), new Canon019NoAlternativeLayerTaxonomyRule(), new Canon020TypedSymfonyRoleRootRule(),
            new Canon021CrudingOwnsGenericCrudRule(), new Canon022StandaloneApplicationDependencyBaselineRule(), new Canon023DevelopmentComposerSymlinkRule(),
            new Canon024ProductionComposerBundleRule(), new Canon025ComponentDualRuntimeModeRule(), new Canon026PlatformVersionBaselineRule(),
            new Canon027DatabaseEngineBaselineRule(), new Canon028DualDoctrineConnectionRule(), new Canon029MandatoryPhpQualityToolingRule(),
            new Canon030DoctrineSchemaParityRule(), new Canon031PhpDocCoverageRule(), new Canon032BundleRegistrationRule(),
            new Canon033ComposerManifestIdentityParityRule(), new Canon034GitignoreBaselineRule(), new Canon035SymfonyContainerReuseRule(),
            new Canon036DocumentationProducerOwnershipRule(), new Canon037GeneratedReferenceArtifactRule(), new Canon038ConfigYamlSubjectPrefixRule(),
            new Canon039PhpTestToolingRule(), new Canon040PhpTestCoverageRule(), new Canon041BehavioralUiTestToolingRule(),
            new Canon042BehavioralUiCoverageRule(), new Canon043DevelopmentComposerDependencyVersionRule(), new Canon044ObjectingSystemFieldNamingRule(),
            new Canon045RepositoryOwnsDoctrineManagerRule(), new Canon046EntityDoesNotCrossAsyncBoundaryRule(),
            new Canon047EntityHasNoOrchestrationDependencyRule(), new Canon048NoRuntimeContainerAccessRule(),
            new Canon049RepositoryHasNoOrchestrationDependencyRule(), new CanonRuleMirrorRule(),
            new ProfileContractRule(), new ForbiddenArchitectureRule(), new NamespaceProfileRule(), new TypedLayerRule(),
            new ServiceInterfaceMirrorRule(), new ComposerPlatformRule(), new DatabaseTablePrefixRule(), new RouteOwnerRootRule(),
            new RoutePathSegmentSeparationRule(), new MutationSafetyRule(), new SecretLeakRule(), new ReleaseEvidenceRule(),
            new DocblockPreservationRule(), new ComponentInventoryRule(),
        ];
    }

    /**
     * @param list<string> $enabledRuleIds
     *
     * @return list<RuleInterface>
     */
    public function only(array $enabledRuleIds): array
    {
        if ([] === $enabledRuleIds) {
            return $this->all();
        }

        $expandedRuleIds = [];
        foreach ($enabledRuleIds as $ruleId) {
            if ('route.owner_token' === $ruleId) {
                $expandedRuleIds[] = 'route.owner_root';
                $expandedRuleIds[] = 'route.path_segment_separation';
                continue;
            }
            $expandedRuleIds[] = $ruleId;
        }

        $enabled = array_fill_keys($expandedRuleIds, true);
        $rules = [];
        foreach ($this->all() as $rule) {
            if (isset($enabled[$rule->id()])) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    /** @return list<array{id:string,area:string,scope:string,summary:string,kind:string}> */
    public function catalog(): array
    {
        $items = [];
        foreach ($this->all() as $rule) {
            $id = $rule->id();
            if (str_starts_with($id, 'canon.') && 'canon.mirror_contract' !== $id) {
                $items[] = ['id' => $id, 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Executable canonical architecture rule.'];
            }
        }

        return array_merge($items, [
            ['id' => 'canon.mirror_contract', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'meta-canon', 'summary' => 'Validates CanonNNN mirror naming/coverage contract.'],
            ['id' => 'profile.contract_validity', 'area' => 'profile', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Ensures component profiles use the common Gating profile contract.'],
            ['id' => 'structure.forbidden_architecture', 'area' => 'structure', 'scope' => 'platform', 'kind' => 'hard-canon', 'summary' => 'Blocks /src/Domain, Port, Adapter, and Adaptor folders.'],
            ['id' => 'namespace.profile_match', 'area' => 'namespace', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Ensures PHP namespaces stay under the namespace declared by component profile.'],
            ['id' => 'layer.typed_class_location', 'area' => 'layer', 'scope' => 'platform', 'kind' => 'hard-canon', 'summary' => 'Ensures class suffixes live in matching typed Symfony folders.'],
            ['id' => 'mirror.service_interface', 'area' => 'mirror', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Ensures Service classes have mirrored ServiceInterface contracts when enabled.'],
            ['id' => 'composer.platform_constraint', 'area' => 'composer', 'scope' => 'platform', 'kind' => 'hard-canon', 'summary' => 'Checks PHP and Symfony package constraints against the ecosystem baseline.'],
            ['id' => 'database.table_prefix', 'area' => 'database', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Checks Doctrine table names against the database prefix declared by component profile.'],
            ['id' => 'route.owner_root', 'area' => 'route', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Ensures routes begin with an allowed stable owner root.'],
            ['id' => 'route.path_segment_separation', 'area' => 'route', 'scope' => 'platform', 'kind' => 'hard-canon', 'summary' => 'Ensures each route concept uses its own slash-separated path segment.'],
            ['id' => 'mutation.safety_firewall', 'area' => 'mutation', 'scope' => 'platform', 'kind' => 'safety-canon', 'summary' => 'Blocks broad destructive cleanup/apply/fix script patterns by default.'],
            ['id' => 'security.secret_leak', 'area' => 'security', 'scope' => 'platform', 'kind' => 'security-canon', 'summary' => 'Scans for obvious secret/token/private-key leaks with redacted evidence.'],
            ['id' => 'release.evidence_manifest', 'area' => 'release', 'scope' => 'profile', 'kind' => 'profile-canon', 'summary' => 'Checks required release/evidence files when release evidence is enabled by profile.'],
            ['id' => 'documentation.docblock_preservation', 'area' => 'documentation', 'scope' => 'platform', 'kind' => 'hard-canon', 'summary' => 'Guards descriptive docblocks from risky formatter configuration.'],
            ['id' => 'inventory.component_surface', 'area' => 'inventory', 'scope' => 'platform', 'kind' => 'reporting-canon', 'summary' => 'Produces a component surface inventory for reports and follow-up gates.'],
        ]);
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_map(static fn (array $item): string => $item['id'], $this->catalog());
    }
}
