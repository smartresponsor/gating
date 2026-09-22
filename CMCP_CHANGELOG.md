# CMCP execution journal

## 2026-09-21 — RC canonical namespace migration

### Reconnaissance baseline

- Read repository contracts: `AGENTS.md`, `README.md`, `MANIFEST.json`, `composer.json`, `docs/canon-rule-contract.md`, runtime entrypoint, representative runtime classes, PHPUnit configuration/tests, workflow configuration, and Gating profile.
- Inspected Git baseline: branch `rc/gating-canon004-publish-20260921`, clean worktree, HEAD `fae188545b77ec15b29fb1385e2f6b4bacc6f053`, upstream synchronized.
- Inspected executable RC diagnostics: 97 canon findings, dominated by the repository-wide legacy `Gating\\Gate\\...` namespace; RC status blocked by canon errors.
- Inspected memory contour: repo-local Gating graph is the active implementation graph; global workspace graph is navigation-only. No repository `memory:scope:resolve` Composer script is declared.
- Read dependency contour contracts from Objecting, Cruding, Viewing, and Interfacing. Gating is infrastructure tooling and does not consume their application runtime surfaces; Canon022 therefore does not require those application dependencies here.

### Canonization rules consulted and target mapping

- `Canon001TechnicalRoleFirstRule`: existing `src/<Role>/...` topology remains in place.
- `Canon004SubjectFolderPlacementRule` and `Canon005MeaningfulNamespaceTokensRule`: no new subject-first or ceremonial directory depth is introduced.
- `Canon007Psr4IdentityRule`: migrate PHP namespaces, imports, tests, entrypoint, profile, and Composer PSR-4 identity together.
- `Canon008ComposerDependencyIntegrityRule`: no foreign application namespace dependency is introduced.
- `Canon010ArchitectureMigrationCompletenessRule`: remove active tracked `Gating\\Gate` references across runtime, tests, configuration, and bootstrap surfaces.
- `Canon015NoToolingArchitectureLeakRule`: Gating remains the tooling owner; no application/business behavior is moved into repository tooling.
- `Canon017DocumentationMatchesRuntimeRule`: authoritative docs are checked for stale namespace references after migration.
- `Canon018ComposerIdentityMappingRule`: canonical component identity `gating/gate` maps to `App\\Gating\\ => src/`; this is the principal RC repair.
- `Canon021CrudingOwnsGenericCrudRule`: no generic application CRUD surface exists or is introduced.
- `Canon022StandaloneApplicationDependencyBaselineRule`: explicitly non-applicable because Gating is infrastructure tooling without Symfony application boot surfaces.
- `Canon023DevelopmentComposerSymlinkRule`, `Canon024ProductionComposerBundleRule`, `Canon025ComponentDualRuntimeModeRule`, `Canon032BundleRegistrationRule`, `Canon033ComposerManifestIdentityParityRule`, and `Canon043DevelopmentComposerDependencyVersionRule`: application/component packaging rules are not activated by this tooling-only namespace repair; no sibling application dependencies or bundle runtime are introduced.
- `Canon026PlatformVersionBaselineRule`: existing PHP 8.4 / Symfony 8.1 constraints remain unchanged.
- `Canon038ConfigYamlSubjectPrefixRule`: no component-owned YAML file is introduced or renamed.

### Selected RC-critical work

Migrate the executable Gating package from legacy `Gating\\Gate\\...` to canonical `App\\Gating\\...`, including Composer PSR-4, runtime imports/declarations, PHPUnit namespaces, CLI entrypoint, and the Gating profile. Then regenerate Composer autoload metadata and run the complete relevant quality/gate suite.

### Material risks

- A partial namespace migration would break the CLI or produce stale imports.
- Existing consumer repositories resolve Gating through Composer package identity `gating/gate`; package identity must remain unchanged while only PHP namespace identity changes.
- Historical/untracked IDE/log material must not be rewritten.

### Gates

- `composer validate --strict`
- Composer autoload regeneration/install
- PHP syntax checks
- `composer test` and `composer test:unit`
- `composer phpstan`
- `composer rector:check`
- `composer cs:check`
- `composer gate`
- RC diagnose/validate after repair
- final Git branch/worktree/upstream inspection

### Verification result

- `composer validate --strict --check-lock`: GREEN.
- PHPUnit unit suite: GREEN, 16 tests / 35 assertions.
- PHPUnit branch coverage execution: GREEN; current evidence records 10.8% lines, 5.3% methods, 67.2% branches and remains a non-blocking Canon040 HIGH_TEST_DEBT warning.
- PHPStan: GREEN.
- Rector dry run: GREEN.
- PHP-CS-Fixer dry run: GREEN after one phpdoc alignment repair.
- Calibration tests: GREEN.
- Gating self-check: GREEN, 68 rules, 0 failures, 1 non-blocking coverage warning.
- Canon024 and Canon025 now classify `gating/gate` as infrastructure tooling rather than requiring fake application production/dual-runtime surfaces.
- Canon050 no longer self-reports prohibited container-type catalog strings from executable canon rule definitions.
- GateRunner policy discovery now ignores artifact-only consumer `.gating/` directories unless the candidate contains the package severity policy marker.

### RC conclusion

> Follow-up note: the conclusion below predates the bidirectional mirror hardening pass. The active Canonization branch currently omits Canon046-Canon052, so final RC integration is blocked until that canonical branch divergence is resolved.

## 2026-09-21 — Bidirectional canon mirror hardening

### Reconnaissance

- Verified that the active Canonization branch does not currently materialize `Canon046` through `Canon052`, while committed Canonization history at `677ff37` / `755fd17` contains those normative rule documents.
- Confirmed that `GateCanonRuleMirrorRule` validated only `Canonization -> Gating`, allowing executable-only `CanonNNN` identities to remain falsely green when the active Canonization branch diverged.

### RC-critical repair

- Extended the mirror contract to validate `Gating -> Canonization` by stable `CanonNNN` identity as well as the existing direct document-to-executable mirror checks.
- Added calibration coverage proving an executable-only `CanonNNN` rule fails the mirror contract.
- Canonization remains read-only for this Gating task; branch divergence is surfaced rather than hidden.

### Verification

- Calibration: GREEN.
- PHPStan: GREEN.
- PHP-CS-Fixer dry run: GREEN.
- Rector dry run: GREEN.
- Gating self-check: correctly BLOCKED on missing active Canonization documents for `Canon046` through `Canon052`; this is now observable instead of false-green.

### RC conclusion

The canonical `App\\Gating\\` namespace migration and owner-side consumer-policy resolution are materially complete and verified. Final RC integration remains blocked by the active Canonization branch omitting normative `Canon046` through `Canon052`; Canon040 coverage remains explicit non-blocking test debt.

## 2026-09-21 — Canon052 owner-config regression repair

- Re-read authoritative `Canon052GatingIntegrationRule.md`: consumer `.gating/` is artifact-only and cannot own normative policy/configuration.
- Confirmed a runtime regression: `GateRunner` defaulted severity policy to `<policy-root>/config/severity.yaml`, causing a normal consumer `vendor/bin/gating check --target=.` to demand prohibited `.gating/config/severity.yaml` state.
- Moved the owner severity policy to canonical `config/gate_severity.yaml` and changed default check/self-check resolution to the Gating owner config surface.
- Updated owner helper/docs references and removed the moved severity file from the legacy `.gating/MANIFEST.json` path list.
- Consumer `.gating/` remains artifact-only; no Facting-side policy workaround is required or allowed.
- `composer validate --strict --check-lock`: PASS.
- `composer quality`: PASS; 68 Gating rules, 0 failures, 1 non-blocking Canon040 warning.
- Facting consumer acceptance: `composer gate` PASS with Canon052 PASS and 0 failures; full `composer quality` PASS (66 tests / 284 assertions / 1 skipped) with only existing Canon040/Canon042 warnings.



## 2026-09-21 — Generic guard/canon alignment

- Re-read authoritative Canon002 and the agent-facing route grammar before changing enforcement.
- Corrected `GateServiceInterfaceMirrorRule` so hard enforcement applies only to discoverable `*ServiceInterface <-> *Service` pairs; standalone `*Interface` contracts are no longer forced into synthetic service pairs.
- Corrected `GateRoutePathSegmentSeparationRule` so only literal `{id}` / `{slug}` placeholders are constrained to the final segment; domain-specific dynamic placeholders are not prohibited by the generic guard.
- Updated calibration for the standalone-interface exception.
- `composer quality`: GREEN; calibration, PHPStan, Rector, CS and self-gate all pass with 0 failures and the existing non-blocking Canon040 warning.
