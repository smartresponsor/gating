<?php

// Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp

declare(strict_types=1);

namespace App\Gating\Registry;

use App\Gating\Contract\GateRuleInterface;
use App\Gating\Rule\Canon\Common\Canon010ArchitectureMigrationCompletenessRule;
use App\Gating\Rule\Canon\Common\Canon017DocumentationMatchesRuntimeRule;
use App\Gating\Rule\Canon\Common\Canon036DocumentationProducerOwnershipRule;
use App\Gating\Rule\Canon\Common\Canon055PlatformIdentityTerminologyRule;
use App\Gating\Rule\Canon\Common\Canon068LocalRuntimeEndpointTopologyRule;
use App\Gating\Rule\Canon\Common\Canon069MergedMasterBranchIntegrityRule;
use App\Gating\Rule\Canon\GateCanonRuleMirrorRule;
use App\Gating\Rule\Canon\JavaScript\Canon001TechnicalRoleFirstRule as JavaScriptCanon001TechnicalRoleFirstRule;
use App\Gating\Rule\Canon\JavaScript\Canon004SubjectFolderPlacementRule as JavaScriptCanon004SubjectFolderPlacementRule;
use App\Gating\Rule\Canon\JavaScript\Canon005MeaningfulNamespaceTokensRule as JavaScriptCanon005MeaningfulNamespaceTokensRule;
use App\Gating\Rule\Canon\JavaScript\Canon006OneDominantTechnicalRoleRule as JavaScriptCanon006OneDominantTechnicalRoleRule;
use App\Gating\Rule\Canon\JavaScript\Canon009ComponentHostBoundaryRule as JavaScriptCanon009ComponentHostBoundaryRule;
use App\Gating\Rule\Canon\JavaScript\Canon011NoSilentFailureRule as JavaScriptCanon011NoSilentFailureRule;
use App\Gating\Rule\Canon\JavaScript\Canon012TypedBoundaryContractRule as JavaScriptCanon012TypedBoundaryContractRule;
use App\Gating\Rule\Canon\JavaScript\Canon015NoToolingArchitectureLeakRule as JavaScriptCanon015NoToolingArchitectureLeakRule;
use App\Gating\Rule\Canon\JavaScript\Canon019NoAlternativeLayerTaxonomyRule as JavaScriptCanon019NoAlternativeLayerTaxonomyRule;
use App\Gating\Rule\Canon\PHP\Canon000ComponentPrefixRule;
use App\Gating\Rule\Canon\PHP\Canon001TechnicalRoleFirstRule;
use App\Gating\Rule\Canon\PHP\Canon002InterfaceTreeMirrorsImplementationRule;
use App\Gating\Rule\Canon\PHP\Canon003DtoIsExplicitRule;
use App\Gating\Rule\Canon\PHP\Canon004SubjectFolderPlacementRule;
use App\Gating\Rule\Canon\PHP\Canon005MeaningfulNamespaceTokensRule;
use App\Gating\Rule\Canon\PHP\Canon006OneDominantTechnicalRoleRule;
use App\Gating\Rule\Canon\PHP\Canon007Psr4IdentityRule;
use App\Gating\Rule\Canon\PHP\Canon008ComposerDependencyIntegrityRule;
use App\Gating\Rule\Canon\PHP\Canon009ComponentHostBoundaryRule;
use App\Gating\Rule\Canon\PHP\Canon011NoSilentFailureRule;
use App\Gating\Rule\Canon\PHP\Canon012TypedBoundaryContractRule;
use App\Gating\Rule\Canon\PHP\Canon013NoPlaceholderProductionLogicRule;
use App\Gating\Rule\Canon\PHP\Canon014ExecutableResponsibilityRule;
use App\Gating\Rule\Canon\PHP\Canon015NoToolingArchitectureLeakRule;
use App\Gating\Rule\Canon\PHP\Canon016ExplicitCompatibilityLifecycleRule;
use App\Gating\Rule\Canon\PHP\Canon018ComposerIdentityMappingRule;
use App\Gating\Rule\Canon\PHP\Canon019NoAlternativeLayerTaxonomyRule;
use App\Gating\Rule\Canon\PHP\Canon020TypedSymfonyRoleRootRule;
use App\Gating\Rule\Canon\PHP\Canon021CrudingOwnsGenericCrudRule;
use App\Gating\Rule\Canon\PHP\Canon022StandaloneApplicationDependencyBaselineRule;
use App\Gating\Rule\Canon\PHP\Canon023DevelopmentComposerSymlinkRule;
use App\Gating\Rule\Canon\PHP\Canon024ProductionComposerBundleRule;
use App\Gating\Rule\Canon\PHP\Canon025ComponentDualRuntimeModeRule;
use App\Gating\Rule\Canon\PHP\Canon026PlatformVersionBaselineRule;
use App\Gating\Rule\Canon\PHP\Canon027DatabaseEngineBaselineRule;
use App\Gating\Rule\Canon\PHP\Canon028DualDoctrineConnectionRule;
use App\Gating\Rule\Canon\PHP\Canon029MandatoryPhpQualityToolingRule;
use App\Gating\Rule\Canon\PHP\Canon030DoctrineSchemaParityRule;
use App\Gating\Rule\Canon\PHP\Canon031PhpDocCoverageRule;
use App\Gating\Rule\Canon\PHP\Canon032BundleRegistrationRule;
use App\Gating\Rule\Canon\PHP\Canon033ComposerManifestIdentityParityRule;
use App\Gating\Rule\Canon\PHP\Canon034GitignoreBaselineRule;
use App\Gating\Rule\Canon\PHP\Canon035SymfonyContainerReuseRule;
use App\Gating\Rule\Canon\PHP\Canon037GeneratedReferenceArtifactRule;
use App\Gating\Rule\Canon\PHP\Canon038ConfigYamlSubjectPrefixRule;
use App\Gating\Rule\Canon\PHP\Canon039PhpTestToolingRule;
use App\Gating\Rule\Canon\PHP\Canon040PhpTestCoverageRule;
use App\Gating\Rule\Canon\PHP\Canon041BehavioralUiTestToolingRule;
use App\Gating\Rule\Canon\PHP\Canon042BehavioralUiCoverageRule;
use App\Gating\Rule\Canon\PHP\Canon043DevelopmentComposerDependencyVersionRule;
use App\Gating\Rule\Canon\PHP\Canon044ObjectingSystemFieldNamingRule;
use App\Gating\Rule\Canon\PHP\Canon045DevelopmentComposerRepositoryClosureRule;
use App\Gating\Rule\Canon\PHP\Canon046VendorIdentityRule;
use App\Gating\Rule\Canon\PHP\Canon047RepositoryOwnsDoctrineManagerRule;
use App\Gating\Rule\Canon\PHP\Canon048EntityDoesNotCrossAsyncBoundaryRule;
use App\Gating\Rule\Canon\PHP\Canon049EntityHasNoOrchestrationDependencyRule;
use App\Gating\Rule\Canon\PHP\Canon050NoRuntimeContainerAccessRule;
use App\Gating\Rule\Canon\PHP\Canon051RepositoryHasNoOrchestrationDependencyRule;
use App\Gating\Rule\Canon\PHP\Canon052GatingIntegrationRule;
use App\Gating\Rule\Canon\PHP\Canon053SiblingComposerSymlinkIsolationRule;
use App\Gating\Rule\Canon\PHP\Canon054DoctrinePhysicalIdentifierNamingRule;
use App\Gating\Rule\Canon\PHP\Canon056ExternalApiOpenApiParityRule;
use App\Gating\Rule\Canon\PHP\Canon057ExternalApiVersionPrefixRule;
use App\Gating\Rule\Canon\PHP\Canon058CanonicalOpenApiSourceRule;
use App\Gating\Rule\Canon\PHP\Canon059OpenApiParityCanonicalSourceRule;
use App\Gating\Rule\Canon\PHP\Canon060OpenApiVersionPrefixRule;
use App\Gating\Rule\Canon\PHP\Canon061OpenApiNelmioProducerDependencyRule;
use App\Gating\Rule\Canon\PHP\Canon062OpenApiProfileCanonicalPathAliasRule;
use App\Gating\Rule\Canon\PHP\Canon063ExternalApiMethodParityRule;
use App\Gating\Rule\Canon\PHP\Canon064FailureContractOwnershipRule;
use App\Gating\Rule\Canon\PHP\Canon065NoFrameworkFailureReimplementationRule;
use App\Gating\Rule\Canon\PHP\Canon066FailureDeclarationInventoryRule;
use App\Gating\Rule\Canon\PHP\Canon067RepositoryRootEntityRule;
use App\Gating\Rule\Canon\Python\Canon001TechnicalRoleFirstRule as PythonCanon001TechnicalRoleFirstRule;
use App\Gating\Rule\Canon\Python\Canon004SubjectFolderPlacementRule as PythonCanon004SubjectFolderPlacementRule;
use App\Gating\Rule\Canon\Python\Canon005MeaningfulNamespaceTokensRule as PythonCanon005MeaningfulNamespaceTokensRule;
use App\Gating\Rule\Canon\Python\Canon006OneDominantTechnicalRoleRule as PythonCanon006OneDominantTechnicalRoleRule;
use App\Gating\Rule\Canon\Python\Canon009ComponentHostBoundaryRule as PythonCanon009ComponentHostBoundaryRule;
use App\Gating\Rule\Canon\Python\Canon011NoSilentFailureRule as PythonCanon011NoSilentFailureRule;
use App\Gating\Rule\Canon\Python\Canon012TypedBoundaryContractRule as PythonCanon012TypedBoundaryContractRule;
use App\Gating\Rule\Canon\Python\Canon015NoToolingArchitectureLeakRule as PythonCanon015NoToolingArchitectureLeakRule;
use App\Gating\Rule\Canon\Python\Canon019NoAlternativeLayerTaxonomyRule as PythonCanon019NoAlternativeLayerTaxonomyRule;
use App\Gating\Rule\Canon\TypeScript\Canon001TechnicalRoleFirstRule as TypeScriptCanon001TechnicalRoleFirstRule;
use App\Gating\Rule\Canon\TypeScript\Canon004SubjectFolderPlacementRule as TypeScriptCanon004SubjectFolderPlacementRule;
use App\Gating\Rule\Canon\TypeScript\Canon005MeaningfulNamespaceTokensRule as TypeScriptCanon005MeaningfulNamespaceTokensRule;
use App\Gating\Rule\Canon\TypeScript\Canon006OneDominantTechnicalRoleRule as TypeScriptCanon006OneDominantTechnicalRoleRule;
use App\Gating\Rule\Canon\TypeScript\Canon009ComponentHostBoundaryRule as TypeScriptCanon009ComponentHostBoundaryRule;
use App\Gating\Rule\Canon\TypeScript\Canon011NoSilentFailureRule as TypeScriptCanon011NoSilentFailureRule;
use App\Gating\Rule\Canon\TypeScript\Canon012TypedBoundaryContractRule as TypeScriptCanon012TypedBoundaryContractRule;
use App\Gating\Rule\Canon\TypeScript\Canon015NoToolingArchitectureLeakRule as TypeScriptCanon015NoToolingArchitectureLeakRule;
use App\Gating\Rule\Canon\TypeScript\Canon019NoAlternativeLayerTaxonomyRule as TypeScriptCanon019NoAlternativeLayerTaxonomyRule;
use App\Gating\Rule\Composer\GateComposerPlatformRule;
use App\Gating\Rule\Database\GateDatabaseTablePrefixRule;
use App\Gating\Rule\Documentation\GateDocblockPreservationRule;
use App\Gating\Rule\Inventory\GateComponentInventoryRule;
use App\Gating\Rule\Layer\GateTypedLayerRule;
use App\Gating\Rule\Mirror\GateServiceInterfaceMirrorRule;
use App\Gating\Rule\Mutation\GateMutationSafetyRule;
use App\Gating\Rule\Namespace\GateNamespaceProfileRule;
use App\Gating\Rule\Profile\GateProfileContractRule;
use App\Gating\Rule\Release\GateReleaseEvidenceRule;
use App\Gating\Rule\Route\GateRouteOwnerRootRule;
use App\Gating\Rule\Route\GateRoutePathSegmentSeparationRule;
use App\Gating\Rule\Security\GateSecretLeakRule;
use App\Gating\Rule\Structure\GateForbiddenArchitectureRule;

/**
 * Provides the rule registry implementation used by the Gating runtime and rule execution flow.
 */
final readonly class GateRuleRegistry
{
    /** @return list<GateRuleInterface> */
    public function all(): array
    {
        return [
            new Canon000ComponentPrefixRule(),
            new Canon001TechnicalRoleFirstRule(),
            new PythonCanon001TechnicalRoleFirstRule(),
            new TypeScriptCanon001TechnicalRoleFirstRule(),
            new JavaScriptCanon001TechnicalRoleFirstRule(),
            new Canon002InterfaceTreeMirrorsImplementationRule(),
            new Canon003DtoIsExplicitRule(),
            new Canon004SubjectFolderPlacementRule(),
            new PythonCanon004SubjectFolderPlacementRule(),
            new TypeScriptCanon004SubjectFolderPlacementRule(),
            new JavaScriptCanon004SubjectFolderPlacementRule(),
            new Canon005MeaningfulNamespaceTokensRule(),
            new PythonCanon005MeaningfulNamespaceTokensRule(),
            new TypeScriptCanon005MeaningfulNamespaceTokensRule(),
            new JavaScriptCanon005MeaningfulNamespaceTokensRule(),
            new Canon006OneDominantTechnicalRoleRule(),
            new PythonCanon006OneDominantTechnicalRoleRule(),
            new TypeScriptCanon006OneDominantTechnicalRoleRule(),
            new JavaScriptCanon006OneDominantTechnicalRoleRule(),
            new Canon007Psr4IdentityRule(),
            new Canon008ComposerDependencyIntegrityRule(),
            new Canon009ComponentHostBoundaryRule(),
            new PythonCanon009ComponentHostBoundaryRule(),
            new TypeScriptCanon009ComponentHostBoundaryRule(),
            new JavaScriptCanon009ComponentHostBoundaryRule(),
            new Canon010ArchitectureMigrationCompletenessRule(),
            new Canon011NoSilentFailureRule(),
            new PythonCanon011NoSilentFailureRule(),
            new TypeScriptCanon011NoSilentFailureRule(),
            new JavaScriptCanon011NoSilentFailureRule(),
            new Canon012TypedBoundaryContractRule(),
            new PythonCanon012TypedBoundaryContractRule(),
            new TypeScriptCanon012TypedBoundaryContractRule(),
            new JavaScriptCanon012TypedBoundaryContractRule(),
            new Canon013NoPlaceholderProductionLogicRule(),
            new Canon014ExecutableResponsibilityRule(),
            new Canon015NoToolingArchitectureLeakRule(),
            new PythonCanon015NoToolingArchitectureLeakRule(),
            new TypeScriptCanon015NoToolingArchitectureLeakRule(),
            new JavaScriptCanon015NoToolingArchitectureLeakRule(),
            new Canon016ExplicitCompatibilityLifecycleRule(),
            new Canon017DocumentationMatchesRuntimeRule(),
            new Canon018ComposerIdentityMappingRule(),
            new Canon019NoAlternativeLayerTaxonomyRule(),
            new PythonCanon019NoAlternativeLayerTaxonomyRule(),
            new TypeScriptCanon019NoAlternativeLayerTaxonomyRule(),
            new JavaScriptCanon019NoAlternativeLayerTaxonomyRule(),
            new Canon020TypedSymfonyRoleRootRule(),
            new Canon021CrudingOwnsGenericCrudRule(),
            new Canon022StandaloneApplicationDependencyBaselineRule(),
            new Canon023DevelopmentComposerSymlinkRule(),
            new Canon024ProductionComposerBundleRule(),
            new Canon025ComponentDualRuntimeModeRule(),
            new Canon026PlatformVersionBaselineRule(),
            new Canon027DatabaseEngineBaselineRule(),
            new Canon028DualDoctrineConnectionRule(),
            new Canon029MandatoryPhpQualityToolingRule(),
            new Canon030DoctrineSchemaParityRule(),
            new Canon031PhpDocCoverageRule(),
            new Canon032BundleRegistrationRule(),
            new Canon033ComposerManifestIdentityParityRule(),
            new Canon034GitignoreBaselineRule(),
            new Canon035SymfonyContainerReuseRule(),
            new Canon036DocumentationProducerOwnershipRule(),
            new Canon037GeneratedReferenceArtifactRule(),
            new Canon038ConfigYamlSubjectPrefixRule(),
            new Canon039PhpTestToolingRule(),
            new Canon040PhpTestCoverageRule(),
            new Canon041BehavioralUiTestToolingRule(),
            new Canon042BehavioralUiCoverageRule(),
            new Canon043DevelopmentComposerDependencyVersionRule(),
            new Canon044ObjectingSystemFieldNamingRule(),
            new Canon045DevelopmentComposerRepositoryClosureRule(),
            new Canon046VendorIdentityRule(),
            new Canon047RepositoryOwnsDoctrineManagerRule(),
            new Canon048EntityDoesNotCrossAsyncBoundaryRule(),
            new Canon049EntityHasNoOrchestrationDependencyRule(),
            new Canon050NoRuntimeContainerAccessRule(),
            new Canon051RepositoryHasNoOrchestrationDependencyRule(),
            new Canon052GatingIntegrationRule(),
            new Canon053SiblingComposerSymlinkIsolationRule(),
            new Canon054DoctrinePhysicalIdentifierNamingRule(),
            new Canon055PlatformIdentityTerminologyRule(),
            new Canon056ExternalApiOpenApiParityRule(),
            new Canon057ExternalApiVersionPrefixRule(),
            new Canon058CanonicalOpenApiSourceRule(),
            new Canon059OpenApiParityCanonicalSourceRule(),
            new Canon060OpenApiVersionPrefixRule(),
            new Canon061OpenApiNelmioProducerDependencyRule(),
            new Canon062OpenApiProfileCanonicalPathAliasRule(),
            new Canon063ExternalApiMethodParityRule(),
            new Canon064FailureContractOwnershipRule(),
            new Canon065NoFrameworkFailureReimplementationRule(),
            new Canon066FailureDeclarationInventoryRule(),
            new Canon067RepositoryRootEntityRule(),
            new Canon068LocalRuntimeEndpointTopologyRule(),
            new Canon069MergedMasterBranchIntegrityRule(),
            new GateCanonRuleMirrorRule(),
            new GateProfileContractRule(),
            new GateForbiddenArchitectureRule(),
            new GateNamespaceProfileRule(),
            new GateTypedLayerRule(),
            new GateServiceInterfaceMirrorRule(),
            new GateComposerPlatformRule(),
            new GateDatabaseTablePrefixRule(),
            new GateRouteOwnerRootRule(),
            new GateRoutePathSegmentSeparationRule(),
            new GateMutationSafetyRule(),
            new GateSecretLeakRule(),
            new GateReleaseEvidenceRule(),
            new GateDocblockPreservationRule(),
            new GateComponentInventoryRule(),
        ];
    }

    /**
     * @param list<string> $enabledRuleIds
     *
     * @return list<GateRuleInterface>
     */
    public function only(array $enabledRuleIds): array
    {
        if ([] === $enabledRuleIds) {
            return array_values(array_filter(
                $this->all(),
                static fn (GateRuleInterface $rule): bool => !str_starts_with($rule->id(), 'canon.') || !preg_match('/\\.(?:python|typescript|javascript)\\./', $rule->id()),
            ));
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
        return [
            ['id' => 'canon.000.component_prefix', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon000 component PHP subject prefixes.'],
            ['id' => 'canon.001.technical_role_first', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon001 technical-role-first source topology.'],
            ['id' => 'canon.001.python.technical_role_first', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks technical-role-first Python package paths.'],
            ['id' => 'canon.001.typescript.technical_role_first', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript TechnicalRoleFirst source topology.'],
            ['id' => 'canon.001.javascript.technical_role_first', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript TechnicalRoleFirst source topology.'],
            ['id' => 'canon.002.interface_tree_mirror', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon002 interface/implementation tree mirroring.'],
            ['id' => 'canon.003.dto_explicit', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon003 explicit DTO naming and placement.'],
            ['id' => 'canon.004.subject_folder_placement', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon004 subject folder placement with retained Doctrine Entity constraints.'],
            ['id' => 'canon.004.python.subject_folder_placement', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks Python subject-first placement.'],
            ['id' => 'canon.004.typescript.subject_folder_placement', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript subject-first placement.'],
            ['id' => 'canon.004.javascript.subject_folder_placement', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript subject-first placement.'],
            ['id' => 'canon.005.meaningful_namespace_tokens', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Detects Canon005 known meaningless namespace-token patterns.'],
            ['id' => 'canon.005.python.meaningful_namespace_tokens', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks Python ceremonial directory candidates.'],
            ['id' => 'canon.005.typescript.meaningful_namespace_tokens', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript ceremonial directory candidates.'],
            ['id' => 'canon.005.javascript.meaningful_namespace_tokens', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript ceremonial directory candidates.'],
            ['id' => 'canon.006.dominant_technical_role', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon006 dominant technical role naming/location.'],
            ['id' => 'canon.006.python.dominant_technical_role', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks explicit Python technical role names against source location.'],
            ['id' => 'canon.006.typescript.dominant_technical_role', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks explicit TypeScript technical role names against source location.'],
            ['id' => 'canon.006.javascript.dominant_technical_role', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks explicit JavaScript technical role names against source location.'],
            ['id' => 'canon.007.psr4_identity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon007 PSR-4 path/namespace/declaration identity.'],
            ['id' => 'canon.008.composer_dependency_integrity', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon008 foreign namespace to Composer dependency integrity.'],
            ['id' => 'canon.009.component_host_boundary', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Enforces Canon009 standalone component versus Host implementation boundary.'],
            ['id' => 'canon.009.python.component_host_boundary', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks Python private Host module imports.'],
            ['id' => 'canon.009.typescript.component_host_boundary', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript private Host module imports.'],
            ['id' => 'canon.009.javascript.component_host_boundary', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript private Host module imports.'],
            ['id' => 'canon.010.migration_completeness', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Checks Canon010 stale architecture references after migration.'],
            ['id' => 'canon.011.no_silent_failure', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces observable mandatory failures and flags silent fallback patterns in PHP.'],
            ['id' => 'canon.011.python.no_silent_failure', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks Python exception handlers in declared production source roots.'],
            ['id' => 'canon.011.typescript.no_silent_failure', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript NoSilentFailure AST evidence.'],
            ['id' => 'canon.011.javascript.no_silent_failure', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript NoSilentFailure AST evidence.'],
            ['id' => 'canon.012.typed_boundary_contract', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Reviews dynamic internal contracts in configured role roots.'],
            ['id' => 'canon.012.python.typed_boundary_contract', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Reviews explicit broad dynamic Python annotations in declared internal roots.'],
            ['id' => 'canon.012.typescript.typed_boundary_contract', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript TypedBoundaryContract AST evidence.'],
            ['id' => 'canon.012.javascript.typed_boundary_contract', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript TypedBoundaryContract AST evidence.'],
            ['id' => 'canon.013.no_placeholder_production_logic', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Blocks known production placeholder logic and reviews TODO/FIXME markers.'],
            ['id' => 'canon.014.executable_responsibility', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Reviews oversized executable orchestration objects for responsibility accumulation.'],
            ['id' => 'canon.015.no_tooling_architecture_leak', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Detects namespaced reusable PHP types under tooling roots.'],
            ['id' => 'canon.015.python.no_tooling_architecture_leak', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Identifies Python reusable tooling type candidates.'],
            ['id' => 'canon.015.typescript.no_tooling_architecture_leak', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Identifies TypeScript reusable tooling type candidates.'],
            ['id' => 'canon.015.javascript.no_tooling_architecture_leak', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Identifies JavaScript reusable tooling type candidates.'],
            ['id' => 'canon.016.explicit_compatibility_lifecycle', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Reviews compatibility surfaces for explicit lifecycle metadata.'],
            ['id' => 'canon.017.documentation_matches_runtime', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks authoritative documentation for configured stale runtime/API tokens.'],
            ['id' => 'canon.018.composer_identity_mapping', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Derives component namespace and PHP subject vocabulary from Composer package identity.'],
            ['id' => 'canon.019.no_alternative_layer_taxonomy', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Blocks competing Domain/Application/Infrastructure and Port/Adapter architecture roots.'],
            ['id' => 'canon.019.python.no_alternative_layer_taxonomy', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Rejects competing layer directories at declared Python package roots.'],
            ['id' => 'canon.019.typescript.no_alternative_layer_taxonomy', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks TypeScript NoAlternativeLayerTaxonomy source topology.'],
            ['id' => 'canon.019.javascript.no_alternative_layer_taxonomy', 'area' => 'canon', 'scope' => 'profile', 'kind' => 'canon-linked', 'summary' => 'Checks JavaScript NoAlternativeLayerTaxonomy source topology.'],
            ['id' => 'canon.020.typed_symfony_role_root', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Blocks generic source roots that hide explicit Symfony/application technical roles.'],
            ['id' => 'canon.021.cruding_owns_generic_crud', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Reviews component-local generic CRUD machinery while exempting EasyAdmin back-office CRUD.'],
            ['id' => 'canon.022.standalone_application_dependency_baseline', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires the mandatory standalone platform baseline while keeping optional Host-composed Enveloping outside it: Cruding, Collectioning, Tabling, Viewing, Interfacing, Objecting, and EasyAdmin as direct runtime dependencies of standalone Symfony applications.'],
            ['id' => 'canon.023.development_composer_symlink', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires local sibling Composer path repositories to use symlink=true in development.'],
            ['id' => 'canon.024.production_composer_bundle', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires composer.prod.json and rejects path/symlink repositories in production.'],
            ['id' => 'canon.025.component_dual_runtime_mode', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires standalone Symfony boot surfaces and a reusable component bundle surface.'],
            ['id' => 'canon.026.platform_version_baseline', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires PHP 8.4+ and Symfony 8.1+ within Symfony 8.x.'],
            ['id' => 'canon.027.database_engine_baseline', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Restricts canonical relational engines to PostgreSQL and SQLite.'],
            ['id' => 'canon.028.dual_doctrine_connection', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Checks canonical Doctrine data/PostgreSQL and infra/SQLite connection roles.'],
            ['id' => 'canon.029.mandatory_php_quality_tooling', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires repository-local PHP-CS-Fixer + PHPStan tooling; external Inspecting verification is orchestration-owned and must not be inferred from Composer dependencies.'],
            ['id' => 'canon.030.doctrine_schema_parity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires Doctrine ORM/migrations repositories to expose executable schema-parity validation against current Entity metadata.'],
            ['id' => 'canon.031.phpdoc_coverage', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Warns when meaningful class or method PHPDoc coverage falls below 70%.'],
            ['id' => 'canon.032.bundle_registration', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires a reusable component bundle to be registered by standalone bundle configuration.'],
            ['id' => 'canon.033.composer_manifest_identity_parity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Keeps development and production Composer package identity aligned without requiring identical dependencies.'],
            ['id' => 'canon.034.gitignore_baseline', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Checks .gitignore coverage for canonical dependency, runtime, local, quality, IDE, and OS noise.'],
            ['id' => 'canon.035.symfony_container_reuse', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Blocks known request-time Symfony container invalidation and unstable cache-identity patterns.'],
            ['id' => 'canon.036.documentation_producer_ownership', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces component documentation-producer topology while reserving Antora site ownership for Documentating.'],
            ['id' => 'canon.037.generated_reference_artifact', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Keeps reproducible generated config/reference.php outside repository source history.'],
            ['id' => 'canon.038.config_yaml_subject_prefix', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Namespaces component-owned YAML filenames with the Canon018 subject token while exempting framework/vendor bootstrap conventions.'],
            ['id' => 'canon.039.php_test_tooling', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires PHPUnit, explicit production source coverage, branch instrumentation, and a persistent standard text coverage summary.'],
            ['id' => 'canon.040.php_test_coverage', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Measures line, method, and branch coverage independently and classifies high test debt.'],
            ['id' => 'canon.041.behavioral_ui_test_tooling', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires Symfony Test Pack, Panther, and repository-local Playwright tooling for standalone Symfony applications.'],
            ['id' => 'canon.042.behavioral_ui_coverage', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Evaluates explicit functional, behavioral, UI, and critical-workflow coverage evidence and classifies behavioral test debt.'],
            ['id' => 'canon.043.development_composer_dependency_version', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires locally linked first-party Composer path dependencies to use exact dev-master constraints.'],
            ['id' => 'canon.044.objecting_system_field_naming', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires Objecting persisted system fields and Doctrine columns to use entity-native names without object/objecting prefixes.'],
            ['id' => 'canon.045.development_composer_repository_closure', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires the root development Composer manifest to expose the reachable local first-party path-repository closure.'],
            ['id' => 'canon.046.vendor_identity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires active platform ownership identity to use canonical Vendor vocabulary rather than parallel tenant identity aliases.'],
            ['id' => 'canon.047.repository_owns_doctrine_manager', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Restricts direct EntityManagerInterface and ManagerRegistry dependencies to src/Repository/.'],
            ['id' => 'canon.048.entity_does_not_cross_async_boundary', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Prevents project Entity dependencies from crossing asynchronous Message transport boundaries.'],
            ['id' => 'canon.049.entity_has_no_orchestration_dependency', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Prevents Entity classes from depending on application orchestration roles and listed runtime services.'],
            ['id' => 'canon.050.no_runtime_container_access', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Restricts container/service-locator dependencies to framework/bootstrap integration.'],
            ['id' => 'canon.051.repository_has_no_orchestration_dependency', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Prevents Repository classes from depending on application orchestration roles and listed side-effect services.'],
            ['id' => 'canon.052.gating_integration', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires canonical consumers to install, symlink, package, and execute Gating through Composer quality verification.'],
            ['id' => 'canon.053.sibling_composer_symlink_isolation', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Rejects sibling Composer symlinks except Gating, Cruding, Viewing, and Interfacing.'],
            ['id' => 'canon.054.doctrine_physical_identifier_naming', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires lower_snake_case Doctrine physical identifiers, underscore naming strategy, and rejects legacy sr_ table ownership.'],
            ['id' => 'canon.055.platform_identity_terminology', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Rejects consumer aliases used as platform/shared ecosystem identity while allowing explicit consumer/domain context and machine locators.'],
            ['id' => 'canon.056.external_api_openapi_parity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Mirrors external runtime API paths with canonical OpenAPI paths; method parity is owned by Canon063.'],
            ['id' => 'canon.057.external_api_version_prefix', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires versioned external API route paths to place vN immediately after /api.'],
            ['id' => 'canon.058.canonical_openapi_source', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires canonical OpenAPI source to live under config/openapi with a subject-prefixed YAML filename.'],
            ['id' => 'canon.059.openapi_parity_canonical_source', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires API/OpenAPI parity to consume only the Canon058 canonical OpenAPI source.'],
            ['id' => 'canon.060.openapi_version_prefix', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires versioned OpenAPI paths to place vN immediately after /api.'],
            ['id' => 'canon.061.openapi_nelmio_producer_dependency', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires OpenAPI-owning repositories to declare direct nelmio/api-doc-bundle dependency.'],
            ['id' => 'canon.062.openapi_profile_canonical_path_alias', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Prevents conflicting OpenAPI profile path declarations and prefers canonical_openapi_path.'],
            ['id' => 'canon.063.external_api_method_parity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires bidirectional METHOD + path parity between runtime external API routes and canonical OpenAPI operations.'],
            ['id' => 'canon.064.failure_contract_ownership', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Keeps the Failing mechanism consumer-agnostic while consumers own concrete failure vocabulary.'],
            ['id' => 'canon.065.no_framework_failure_reimplementation', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Allows Symfony/RFC 9457 integration but rejects known framework error-handling replacement machinery in Failing.'],
            ['id' => 'canon.066.failure_declaration_inventory', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires explicit failure declarations and deterministic operation failure inventory primitives.'],
            ['id' => 'canon.067.repository_root_entity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires canonical Symfony components to own their Composer-subject root Entity, except Interfacing, Viewing, and Gating.'],
            ['id' => 'canon.068.local_runtime_endpoint_topology', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Enforces stable App, Mobile Edge, Console MCP transport, Cloudflare tunnel, and browser/CDP endpoint ownership across Windows and Ubuntu.'],
            ['id' => 'canon.069.merged_master_branch_integrity', 'area' => 'canon', 'scope' => 'platform', 'kind' => 'canon-linked', 'summary' => 'Requires all local and fetched remote branch commits to be reachable from master; remote refresh and final master quality are orchestration-owned.'],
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
        ];
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_map(static fn (array $item): string => $item['id'], $this->catalog());
    }
}
