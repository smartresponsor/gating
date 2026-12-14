# PAQ: deterministic Gating and semantic Inspecting migration inventory

Source snapshot: Canonization 74bf5a6915afd3863b933dd23121a5e3f8d248d2; Gating 156b8318ee8ba57b72faae56ad15bf46ce55dd5f.
Destination: smartresponsor/inspecting#26.

This is a migration register, not a declaration of completed migration. All 70 normative documents and all 112 registered executor IDs are represented. Dispositions are first-pass triage. Lexical status markers are evidence for review, not an exhaustive control-flow analysis. A rule without a warning literal can still be heuristic, incomplete or incorrectly skipped. Source paths identify the preservation baseline; retain existing findings and tests until destination parity is qualified. No new normative ID or automatic reclassification of warnings as failures.

## Normative identities (70)

| Identity | Document (relative to Rule/) | Proposed disposition | Next decision |
| --- | --- | --- | --- |
| Canon000 | `PHP/Canon000ComponentPrefixRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon001 | `Common/Canon001TechnicalRoleFirstRule.md` | split | Keep known order conflict; unknown-role review to Inspecting. Check PHP root vocabulary versus unknown-root policy. |
| Canon002 | `PHP/Canon002InterfaceTreeMirrorsImplementationRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon003 | `PHP/Canon003DtoIsExplicitRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon004 | `Common/Canon004SubjectFolderPlacementRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon005 | `Common/Canon005MeaningfulNamespaceTokensRule.md` | split | Retain only explicitly prohibited exact sequences; assess current failed/warning-severity sequences before promotion. Move adjacent-token and meaning review. |
| Canon006 | `Common/Canon006OneDominantTechnicalRoleRule.md` | split | Keep explicit role/location and module-order conflict; compound or unknown-root review to Inspecting. |
| Canon007 | `PHP/Canon007Psr4IdentityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon008 | `PHP/Canon008ComposerDependencyIntegrityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon009 | `Common/Canon009ComponentHostBoundaryRule.md` | split | Keep exact private Host import checks; dynamic binding and ownership inference to Inspecting. Audit missing vocabulary versus non-applicability. |
| Canon010 | `Common/Canon010ArchitectureMigrationCompletenessRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon011 | `Common/Canon011NoSilentFailureRule.md` | split | Keep inert catch prohibition; contextual empty fallback and unresolved callback candidates to Inspecting. |
| Canon012 | `Common/Canon012TypedBoundaryContractRule.md` | inspection-first | Current broad-type findings require semantic review; retain only independently specified prohibited contracts and mandatory evidence. |
| Canon013 | `PHP/Canon013NoPlaceholderProductionLogicRule.md` | split | Keep explicit production placeholder prohibitions; TODO/FIXME readiness review to Inspecting. |
| Canon014 | `PHP/Canon014ExecutableResponsibilityRule.md` | inspection-first | Move executable size and responsibility heuristic; no line-count proof of orchestration defect. |
| Canon015 | `Common/Canon015NoToolingArchitectureLeakRule.md` | inspection-first | Move named tooling type candidates; a later gate may prove a specific prohibited runtime dependency. |
| Canon016 | `PHP/Canon016ExplicitCompatibilityLifecycleRule.md` | inspection-first | Move name-based lifecycle guesses; explicit required lifecycle metadata may become a separately specified invariant. |
| Canon017 | `Common/Canon017DocumentationMatchesRuntimeRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon018 | `PHP/Canon018ComposerIdentityMappingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon019 | `Common/Canon019NoAlternativeLayerTaxonomyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon020 | `PHP/Canon020TypedSymfonyRoleRootRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon021 | `PHP/Canon021CrudingOwnsGenericCrudRule.md` | inspection-first | Move inferred generic CRUD duplication; preserve EasyAdmin exception and explicit ownership if a deterministic predicate is established. |
| Canon022 | `PHP/Canon022StandaloneApplicationDependencyBaselineRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon023 | `PHP/Canon023DevelopmentComposerSymlinkRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon024 | `PHP/Canon024ProductionComposerBundleRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon025 | `PHP/Canon025ComponentDualRuntimeModeRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon026 | `PHP/Canon026PlatformVersionBaselineRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon027 | `PHP/Canon027DatabaseEngineBaselineRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon028 | `PHP/Canon028DualDoctrineConnectionRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon029 | `PHP/Canon029MandatoryPhpQualityToolingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon030 | `PHP/Canon030DoctrineSchemaParityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon031 | `PHP/Canon031PhpDocCoverageRule.md` | threshold-split | Audit objective coverage threshold and denominator; semantic PHPDoc meaningfulness to Inspecting; do not blindly elevate heuristic scoring. |
| Canon032 | `PHP/Canon032BundleRegistrationRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon033 | `PHP/Canon033ComposerManifestIdentityParityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon034 | `PHP/Canon034GitignoreBaselineRule.md` | threshold-split | Missing .gitignore remains FAIL; formalize required ignore categories and effective patterns before making incomplete baseline FAIL. |
| Canon035 | `PHP/Canon035SymfonyContainerReuseRule.md` | split | Keep known request-time invalidation prohibition; ambiguous custom container identity review to Inspecting. |
| Canon036 | `Common/Canon036DocumentationProducerOwnershipRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon037 | `PHP/Canon037GeneratedReferenceArtifactRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon038 | `PHP/Canon038ConfigYamlSubjectPrefixRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon039 | `PHP/Canon039PhpTestToolingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon040 | `PHP/Canon040PhpTestCoverageRule.md` | threshold-split | Keep objectively defined coverage thresholds and evidence freshness/provenance as gating; missing/invalid evidence not a quality smell; debt metrics to Inspecting. |
| Canon041 | `PHP/Canon041BehavioralUiTestToolingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon042 | `PHP/Canon042BehavioralUiCoverageRule.md` | threshold-split | Keep objective behavioral/UI coverage and inventory provenance gates; quality/debt recommendations to Inspecting. |
| Canon043 | `PHP/Canon043DevelopmentComposerDependencyVersionRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon044 | `PHP/Canon044ObjectingSystemFieldNamingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon045 | `PHP/Canon045DevelopmentComposerRepositoryClosureRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon046 | `PHP/Canon046VendorIdentityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon047 | `PHP/Canon047RepositoryOwnsDoctrineManagerRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon048 | `PHP/Canon048EntityDoesNotCrossAsyncBoundaryRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon049 | `PHP/Canon049EntityHasNoOrchestrationDependencyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon050 | `PHP/Canon050NoRuntimeContainerAccessRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon051 | `PHP/Canon051RepositoryHasNoOrchestrationDependencyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon052 | `PHP/Canon052GatingIntegrationRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon053 | `PHP/Canon053SiblingComposerSymlinkIsolationRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon054 | `PHP/Canon054DoctrinePhysicalIdentifierNamingRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon055 | `Common/Canon055PlatformIdentityTerminologyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon056 | `PHP/Canon056ExternalApiOpenApiParityRule.md` | evidence-split | Keep bidirectional path parity; unresolved grammar inventory must not masquerade as PASS; define evidence completeness or explicit non-applicability. |
| Canon057 | `PHP/Canon057ExternalApiVersionPrefixRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon058 | `PHP/Canon058CanonicalOpenApiSourceRule.md` | evidence-split | Keep canonical source violation; generated/published artifact observations belong to reporting or Inspecting. |
| Canon059 | `PHP/Canon059OpenApiParityCanonicalSourceRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon060 | `PHP/Canon060OpenApiVersionPrefixRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon061 | `PHP/Canon061OpenApiNelmioProducerDependencyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon062 | `PHP/Canon062OpenApiProfileCanonicalPathAliasRule.md` | evidence-split | Keep conflicting path alias FAIL; agreed deprecated alias is migration finding until explicit removal invariant. |
| Canon063 | `PHP/Canon063ExternalApiMethodParityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon064 | `PHP/Canon064FailureContractOwnershipRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon065 | `PHP/Canon065NoFrameworkFailureReimplementationRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon066 | `PHP/Canon066FailureDeclarationInventoryRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon067 | `PHP/Canon067RepositoryRootEntityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon068 | `Common/Canon068LocalRuntimeEndpointTopologyRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |
| Canon069 | `Common/Canon069MergedMasterBranchIntegrityRule.md` | retain-audit | Retain existing enforcement provisionally; verify deterministic predicate, applicability and evidence completeness before certification. |

## Executable inventory (112)

| Rule ID | Source | Warning literal | Proposed disposition |
| --- | --- | --- | --- |
| `canon.000.component_prefix` | `src/Rule/Canon/PHP/Canon000ComponentPrefixRule.php` | no | retain-audit |
| `canon.001.javascript.technical_role_first` | `src/Rule/Canon/JavaScript/Canon001TechnicalRoleFirstRule.php` | yes | split |
| `canon.001.python.technical_role_first` | `src/Rule/Canon/Python/Canon001TechnicalRoleFirstRule.php` | yes | split |
| `canon.001.technical_role_first` | `src/Rule/Canon/PHP/Canon001TechnicalRoleFirstRule.php` | no | split |
| `canon.001.typescript.technical_role_first` | `src/Rule/Canon/TypeScript/Canon001TechnicalRoleFirstRule.php` | yes | split |
| `canon.002.interface_tree_mirror` | `src/Rule/Canon/PHP/Canon002InterfaceTreeMirrorsImplementationRule.php` | no | retain-audit |
| `canon.003.dto_explicit` | `src/Rule/Canon/PHP/Canon003DtoIsExplicitRule.php` | no | retain-audit |
| `canon.004.javascript.subject_folder_placement` | `src/Rule/Canon/JavaScript/Canon004SubjectFolderPlacementRule.php` | no | retain-audit |
| `canon.004.python.subject_folder_placement` | `src/Rule/Canon/Python/Canon004SubjectFolderPlacementRule.php` | no | retain-audit |
| `canon.004.subject_folder_placement` | `src/Rule/Canon/PHP/Canon004SubjectFolderPlacementRule.php` | no | retain-audit |
| `canon.004.typescript.subject_folder_placement` | `src/Rule/Canon/TypeScript/Canon004SubjectFolderPlacementRule.php` | no | retain-audit |
| `canon.005.javascript.meaningful_namespace_tokens` | `src/Rule/Canon/JavaScript/Canon005MeaningfulNamespaceTokensRule.php` | yes | split |
| `canon.005.meaningful_namespace_tokens` | `src/Rule/Canon/PHP/Canon005MeaningfulNamespaceTokensRule.php` | yes | split |
| `canon.005.python.meaningful_namespace_tokens` | `src/Rule/Canon/Python/Canon005MeaningfulNamespaceTokensRule.php` | yes | split |
| `canon.005.typescript.meaningful_namespace_tokens` | `src/Rule/Canon/TypeScript/Canon005MeaningfulNamespaceTokensRule.php` | yes | split |
| `canon.006.dominant_technical_role` | `src/Rule/Canon/PHP/Canon006OneDominantTechnicalRoleRule.php` | no | split |
| `canon.006.javascript.dominant_technical_role` | `src/Rule/Canon/JavaScript/Canon006OneDominantTechnicalRoleRule.php` | yes | split |
| `canon.006.python.dominant_technical_role` | `src/Rule/Canon/Python/Canon006OneDominantTechnicalRoleRule.php` | yes | split |
| `canon.006.typescript.dominant_technical_role` | `src/Rule/Canon/TypeScript/Canon006OneDominantTechnicalRoleRule.php` | yes | split |
| `canon.007.psr4_identity` | `src/Rule/Canon/PHP/Canon007Psr4IdentityRule.php` | no | retain-audit |
| `canon.008.composer_dependency_integrity` | `src/Rule/Canon/PHP/Canon008ComposerDependencyIntegrityRule.php` | no | retain-audit |
| `canon.009.component_host_boundary` | `src/Rule/Canon/PHP/Canon009ComponentHostBoundaryRule.php` | no | split |
| `canon.009.javascript.component_host_boundary` | `src/Rule/Canon/JavaScript/Canon009ComponentHostBoundaryRule.php` | yes | split |
| `canon.009.python.component_host_boundary` | `src/Rule/Canon/Python/Canon009ComponentHostBoundaryRule.php` | yes | split |
| `canon.009.typescript.component_host_boundary` | `src/Rule/Canon/TypeScript/Canon009ComponentHostBoundaryRule.php` | yes | split |
| `canon.010.migration_completeness` | `src/Rule/Canon/Common/Canon010ArchitectureMigrationCompletenessRule.php` | no | retain-audit |
| `canon.011.javascript.no_silent_failure` | `src/Rule/Canon/JavaScript/Canon011NoSilentFailureRule.php` | yes | split |
| `canon.011.no_silent_failure` | `src/Rule/Canon/PHP/Canon011NoSilentFailureRule.php` | yes | split |
| `canon.011.python.no_silent_failure` | `src/Rule/Canon/Python/Canon011NoSilentFailureRule.php` | yes | split |
| `canon.011.typescript.no_silent_failure` | `src/Rule/Canon/TypeScript/Canon011NoSilentFailureRule.php` | yes | split |
| `canon.012.javascript.typed_boundary_contract` | `src/Rule/Canon/JavaScript/Canon012TypedBoundaryContractRule.php` | yes | inspection-first |
| `canon.012.python.typed_boundary_contract` | `src/Rule/Canon/Python/Canon012TypedBoundaryContractRule.php` | yes | inspection-first |
| `canon.012.typed_boundary_contract` | `src/Rule/Canon/PHP/Canon012TypedBoundaryContractRule.php` | yes | inspection-first |
| `canon.012.typescript.typed_boundary_contract` | `src/Rule/Canon/TypeScript/Canon012TypedBoundaryContractRule.php` | yes | inspection-first |
| `canon.013.no_placeholder_production_logic` | `src/Rule/Canon/PHP/Canon013NoPlaceholderProductionLogicRule.php` | yes | split |
| `canon.014.executable_responsibility` | `src/Rule/Canon/PHP/Canon014ExecutableResponsibilityRule.php` | yes | inspection-first |
| `canon.015.javascript.no_tooling_architecture_leak` | `src/Rule/Canon/JavaScript/Canon015NoToolingArchitectureLeakRule.php` | yes | inspection-first |
| `canon.015.no_tooling_architecture_leak` | `src/Rule/Canon/PHP/Canon015NoToolingArchitectureLeakRule.php` | yes | inspection-first |
| `canon.015.python.no_tooling_architecture_leak` | `src/Rule/Canon/Python/Canon015NoToolingArchitectureLeakRule.php` | yes | inspection-first |
| `canon.015.typescript.no_tooling_architecture_leak` | `src/Rule/Canon/TypeScript/Canon015NoToolingArchitectureLeakRule.php` | yes | inspection-first |
| `canon.016.explicit_compatibility_lifecycle` | `src/Rule/Canon/PHP/Canon016ExplicitCompatibilityLifecycleRule.php` | yes | inspection-first |
| `canon.017.documentation_matches_runtime` | `src/Rule/Canon/Common/Canon017DocumentationMatchesRuntimeRule.php` | no | retain-audit |
| `canon.018.composer_identity_mapping` | `src/Rule/Canon/PHP/Canon018ComposerIdentityMappingRule.php` | no | retain-audit |
| `canon.019.javascript.no_alternative_layer_taxonomy` | `src/Rule/Canon/JavaScript/Canon019NoAlternativeLayerTaxonomyRule.php` | no | retain-audit |
| `canon.019.no_alternative_layer_taxonomy` | `src/Rule/Canon/PHP/Canon019NoAlternativeLayerTaxonomyRule.php` | no | retain-audit |
| `canon.019.python.no_alternative_layer_taxonomy` | `src/Rule/Canon/Python/Canon019NoAlternativeLayerTaxonomyRule.php` | no | retain-audit |
| `canon.019.typescript.no_alternative_layer_taxonomy` | `src/Rule/Canon/TypeScript/Canon019NoAlternativeLayerTaxonomyRule.php` | no | retain-audit |
| `canon.020.typed_symfony_role_root` | `src/Rule/Canon/PHP/Canon020TypedSymfonyRoleRootRule.php` | no | retain-audit |
| `canon.021.cruding_owns_generic_crud` | `src/Rule/Canon/PHP/Canon021CrudingOwnsGenericCrudRule.php` | yes | inspection-first |
| `canon.022.standalone_application_dependency_baseline` | `src/Rule/Canon/PHP/Canon022StandaloneApplicationDependencyBaselineRule.php` | no | retain-audit |
| `canon.023.development_composer_symlink` | `src/Rule/Canon/PHP/Canon023DevelopmentComposerSymlinkRule.php` | no | retain-audit |
| `canon.024.production_composer_bundle` | `src/Rule/Canon/PHP/Canon024ProductionComposerBundleRule.php` | no | retain-audit |
| `canon.025.component_dual_runtime_mode` | `src/Rule/Canon/PHP/Canon025ComponentDualRuntimeModeRule.php` | no | retain-audit |
| `canon.026.platform_version_baseline` | `src/Rule/Canon/PHP/Canon026PlatformVersionBaselineRule.php` | no | retain-audit |
| `canon.027.database_engine_baseline` | `src/Rule/Canon/PHP/Canon027DatabaseEngineBaselineRule.php` | no | retain-audit |
| `canon.028.dual_doctrine_connection` | `src/Rule/Canon/PHP/Canon028DualDoctrineConnectionRule.php` | no | retain-audit |
| `canon.029.mandatory_php_quality_tooling` | `src/Rule/Canon/PHP/Canon029MandatoryPhpQualityToolingRule.php` | no | retain-audit |
| `canon.030.doctrine_schema_parity` | `src/Rule/Canon/PHP/Canon030DoctrineSchemaParityRule.php` | no | retain-audit |
| `canon.031.phpdoc_coverage` | `src/Rule/Canon/PHP/Canon031PhpDocCoverageRule.php` | yes | threshold-split |
| `canon.032.bundle_registration` | `src/Rule/Canon/PHP/Canon032BundleRegistrationRule.php` | no | retain-audit |
| `canon.033.composer_manifest_identity_parity` | `src/Rule/Canon/PHP/Canon033ComposerManifestIdentityParityRule.php` | no | retain-audit |
| `canon.034.gitignore_baseline` | `src/Rule/Canon/PHP/Canon034GitignoreBaselineRule.php` | yes | threshold-split |
| `canon.035.symfony_container_reuse` | `src/Rule/Canon/PHP/Canon035SymfonyContainerReuseRule.php` | yes | split |
| `canon.036.documentation_producer_ownership` | `src/Rule/Canon/Common/Canon036DocumentationProducerOwnershipRule.php` | no | retain-audit |
| `canon.037.generated_reference_artifact` | `src/Rule/Canon/PHP/Canon037GeneratedReferenceArtifactRule.php` | yes | retain-audit |
| `canon.038.config_yaml_subject_prefix` | `src/Rule/Canon/PHP/Canon038ConfigYamlSubjectPrefixRule.php` | no | retain-audit |
| `canon.039.php_test_tooling` | `src/Rule/Canon/PHP/Canon039PhpTestToolingRule.php` | no | retain-audit |
| `canon.040.php_test_coverage` | `src/Rule/Canon/PHP/Canon040PhpTestCoverageRule.php` | yes | threshold-split |
| `canon.041.behavioral_ui_test_tooling` | `src/Rule/Canon/PHP/Canon041BehavioralUiTestToolingRule.php` | no | retain-audit |
| `canon.042.behavioral_ui_coverage` | `src/Rule/Canon/PHP/Canon042BehavioralUiCoverageRule.php` | yes | threshold-split |
| `canon.043.development_composer_dependency_version` | `src/Rule/Canon/PHP/Canon043DevelopmentComposerDependencyVersionRule.php` | no | retain-audit |
| `canon.044.objecting_system_field_naming` | `src/Rule/Canon/PHP/Canon044ObjectingSystemFieldNamingRule.php` | no | retain-audit |
| `canon.045.development_composer_repository_closure` | `src/Rule/Canon/PHP/Canon045DevelopmentComposerRepositoryClosureRule.php` | no | retain-audit |
| `canon.046.vendor_identity` | `src/Rule/Canon/PHP/Canon046VendorIdentityRule.php` | no | retain-audit |
| `canon.047.repository_owns_doctrine_manager` | `src/Rule/Canon/PHP/Canon047RepositoryOwnsDoctrineManagerRule.php` | no | retain-audit |
| `canon.048.entity_does_not_cross_async_boundary` | `src/Rule/Canon/PHP/Canon048EntityDoesNotCrossAsyncBoundaryRule.php` | no | retain-audit |
| `canon.049.entity_has_no_orchestration_dependency` | `src/Rule/Canon/PHP/Canon049EntityHasNoOrchestrationDependencyRule.php` | no | retain-audit |
| `canon.050.no_runtime_container_access` | `src/Rule/Canon/PHP/Canon050NoRuntimeContainerAccessRule.php` | no | retain-audit |
| `canon.051.repository_has_no_orchestration_dependency` | `src/Rule/Canon/PHP/Canon051RepositoryHasNoOrchestrationDependencyRule.php` | no | retain-audit |
| `canon.052.gating_integration` | `src/Rule/Canon/PHP/Canon052GatingIntegrationRule.php` | no | retain-audit |
| `canon.053.sibling_composer_symlink_isolation` | `src/Rule/Canon/PHP/Canon053SiblingComposerSymlinkIsolationRule.php` | no | retain-audit |
| `canon.054.doctrine_physical_identifier_naming` | `src/Rule/Canon/PHP/Canon054DoctrinePhysicalIdentifierNamingRule.php` | no | retain-audit |
| `canon.055.platform_identity_terminology` | `src/Rule/Canon/Common/Canon055PlatformIdentityTerminologyRule.php` | no | retain-audit |
| `canon.056.external_api_openapi_parity` | `src/Rule/Canon/PHP/Canon056ExternalApiOpenApiParityRule.php` | yes | evidence-split |
| `canon.057.external_api_version_prefix` | `src/Rule/Canon/PHP/Canon057ExternalApiVersionPrefixRule.php` | no | retain-audit |
| `canon.058.canonical_openapi_source` | `src/Rule/Canon/PHP/Canon058CanonicalOpenApiSourceRule.php` | yes | evidence-split |
| `canon.059.openapi_parity_canonical_source` | `src/Rule/Canon/PHP/Canon059OpenApiParityCanonicalSourceRule.php` | no | retain-audit |
| `canon.060.openapi_version_prefix` | `src/Rule/Canon/PHP/Canon060OpenApiVersionPrefixRule.php` | no | retain-audit |
| `canon.061.openapi_nelmio_producer_dependency` | `src/Rule/Canon/PHP/Canon061OpenApiNelmioProducerDependencyRule.php` | no | retain-audit |
| `canon.062.openapi_profile_canonical_path_alias` | `src/Rule/Canon/PHP/Canon062OpenApiProfileCanonicalPathAliasRule.php` | yes | evidence-split |
| `canon.063.external_api_method_parity` | `src/Rule/Canon/PHP/Canon063ExternalApiMethodParityRule.php` | yes | retain-audit |
| `canon.064.failure_contract_ownership` | `src/Rule/Canon/PHP/Canon064FailureContractOwnershipRule.php` | no | retain-audit |
| `canon.065.no_framework_failure_reimplementation` | `src/Rule/Canon/PHP/Canon065NoFrameworkFailureReimplementationRule.php` | no | retain-audit |
| `canon.066.failure_declaration_inventory` | `src/Rule/Canon/PHP/Canon066FailureDeclarationInventoryRule.php` | no | retain-audit |
| `canon.067.repository_root_entity` | `src/Rule/Canon/PHP/Canon067RepositoryRootEntityRule.php` | no | retain-audit |
| `canon.068.local_runtime_endpoint_topology` | `src/Rule/Canon/Common/Canon068LocalRuntimeEndpointTopologyRule.php` | no | retain-audit |
| `canon.069.merged_master_branch_integrity` | `src/Rule/Canon/Common/Canon069MergedMasterBranchIntegrityRule.php` | no | retain-audit |
| `canon.mirror_contract` | `src/Rule/Canon/GateCanonRuleMirrorRule.php` | no | retain-audit |
| `composer.platform_constraint` | `src/Rule/Composer/GateComposerPlatformRule.php` | no | retain-audit |
| `database.table_prefix` | `src/Rule/Database/GateDatabaseTablePrefixRule.php` | no | retain-audit |
| `documentation.docblock_preservation` | `src/Rule/Documentation/GateDocblockPreservationRule.php` | no | retain-audit |
| `inventory.component_surface` | `src/Rule/Inventory/GateComponentInventoryRule.php` | no | reporting |
| `layer.typed_class_location` | `src/Rule/Layer/GateTypedLayerRule.php` | no | retain-audit |
| `mirror.service_interface` | `src/Rule/Mirror/GateServiceInterfaceMirrorRule.php` | no | retain-audit |
| `mutation.safety_firewall` | `src/Rule/Mutation/GateMutationSafetyRule.php` | no | retain-audit |
| `namespace.profile_match` | `src/Rule/Namespace/GateNamespaceProfileRule.php` | no | retain-audit |
| `profile.contract_validity` | `src/Rule/Profile/GateProfileContractRule.php` | no | retain-audit |
| `release.evidence_manifest` | `src/Rule/Release/GateReleaseEvidenceRule.php` | no | evidence-split |
| `route.owner_root` | `src/Rule/Route/GateRouteOwnerRootRule.php` | no | retain-audit |
| `route.path_segment_separation` | `src/Rule/Route/GateRoutePathSegmentSeparationRule.php` | no | retain-audit |
| `security.secret_leak` | `src/Rule/Security/GateSecretLeakRule.php` | no | split |
| `structure.forbidden_architecture` | `src/Rule/Structure/GateForbiddenArchitectureRule.php` | no | retain-audit |

## Snapshot totals

- Normative identities: 70.
- Executable registry entries: 112.
- Executors containing a warning literal: 39.
- Dispositions: evidence-split=4, inspection-first=11, reporting=1, retain-audit=69, split=23, threshold-split=4.

## Ordered cutover

1. Recover Inspecting owner custody and verify local/remote heads, cleanliness and actual analyzer registration; no Git safe.directory bypass.
2. Qualify native independent analyzers and migrate candidate fixtures (same positive/negative findings, location, confidence and evidence). Do not make Inspecting depend on Gating or invoke its rules. Preserve severity and evidence semantics, not necessarily identical output shape.
3. For mixed rules, remove review branches only after destination evidence parity; for inspection-only rules, preserve identity history and update the normative/mirror/registry contracts atomically. Missing required evidence fails; non-applicability must be explicit.
4. Resolve each threshold and legacy alias decision. Do not silently convert a configured skip to PASS or a speculative finding to FAIL.
5. Remove remaining advisory status and waiver capability from normative enforcement; separate inventory/reporting and operational errors from pass/fail decisions. Validate all declared stack profiles and consumer compatibility before adoption.

Phase 1 guard: explicit existing canon.* failed/error results cannot be demoted or suppressed by reporting configuration. Legacy review branches, failed/warning-severity candidates, operational non-Canon policy and skip behavior remain unchanged pending qualified transfer. This is not final binary-only enforcement.

## Completed cutover: Canon014

Inspecting PR #27, merged c024b4e50928cfce4418dc2e0346479017ac44ed; native quality PASS (87 tests/439 assertions, legacy coverage warnings remain), CLI and exact fixture parity. Active Canon014 retired, historical ID reserved. Registry and three owned selectors removed; snapshot rows above remain as historical baseline. External custom selectors must remove canon.014.executable_responsibility and select php-executable-responsibility in Inspecting instead; constructor thresholds are not automatically mapped from arbitrary consumer profiles.

## Completed cutover: Canon015

Inspecting PR #28 merged 901f88022774ee8d59d46b254651e74d74a34f93. Native quality PASS 111/486; 24 focused tests/47 assertions, exact 36-finding legacy parity, four native CLI selections. Four advisory executors and six owned selectors removed; historical identity reserved. PHP text heuristic and stub exclusions retained, Python/TS/JS AST evidence preserved in independent destination analyzers. External selectors and parser provisioning must be migrated; Windows and installed-package execution not qualified. Historical baseline rows above remain unchanged.

## Completed cutover: Canon012

Inspecting PR #29 merged c274f5f4232e91359da04ba0583a4bb32744467a. Native quality PASS 129/531; exact nine-finding fixture parity, four native CLI selections and explicit unavailable failure. Four advisory executors and six owned selectors removed; historical identity reserved. Target scope must be migrated to .inspecting-typed-boundary.json; no automatic inference. PHP legacy text heuristic, other AST candidates retained. External custom selectors and installed consumers not qualified. Baseline rows above remain unchanged.

## Completed cutover: Canon016

Inspecting PR #30 merged 59cb55952ee4f33f8e76e69263e481785d7d942b. Native quality PASS 135/562; six new tests/31 assertions, exact four-finding legacy parity and native CLI PASS. One advisory executor and three owned selectors removed; historical identity reserved. PHP-only filename/marker heuristic, not lifecycle completeness proof. External custom selectors and installed consumers not qualified. Historical baseline rows above remain unchanged.

## Owner clarification — superseding normative retirements

Canon012/014/015/016 are restored to the active Canonization inventory. The retirement language in the historical cutover records above is superseded, not the qualified analyzer migrations. Owner-authored normative requirements, prohibitions and exceptions remain binding. Deterministic Gating coverage is explicitly pending for these four identities; structural mirror reports the gap separately. No new speculative executor. Canon021 stays active and unchanged. Future triage must distinguish owner policy from industry quality, not use current detector strength to retire a normative rule.

## Final owner classification

Explicit owner classification supersedes the temporary restoration of Canon012/014/015/016. These are industry quality topics, not active owner architecture. Retire the four identities, keep historical provenance and existing Inspecting analyzers/guidance. Restore strict active mirror with no pending-coverage exception. Other 66 normative documents and Canon021 unchanged.

## Owner-approved cutover: Canon011/013/031/040/042

Inspecting PR #32 merged f225c782f626df5ebe214cc79bcef3ea33f2032e. Eight independent analyzers, native quality159/637, focused24/75, eight CLI selections, old failure/placeholder finding evidence retained, exact test/behavioral coverage metrics and debt evidence. PHPDoc AST denominator deliberately corrected. Retire five industry-only identities and eight Gating executors; preserve other owner rules and tooling requirements. External profile selector/scope migration and installed/Windows qualification remain pending.

## Owner-approved stack quality cutover

Inspecting PR #33 merged 95c7b12ff69d1620f7b8c3667960166a9e11c784. Canon029/034/035/039/041 retired; five analyzers, focused7/30, native PHPUnit166/667, PHPStan and formatting pass, five CLI selections, legacy evidence parity with additional semantic container findings. Legacy Canon035 self-matches scanner literals; transitional gate excludes only that rule and passes, full quality rerun after cutover. External verification policy preserved verbatim. Canon037 explanatory cross-reference only; retained requirements unchanged. Canon007/018/030 and 008/010/017 untouched.
