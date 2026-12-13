# Canon Rule Contract

Canonization owns normative architecture rules. Gating owns executable
enforcement of those rules.

## Identity

The stable cross-repository foreign key is `CanonNNN`.

The normative document and its direct executable projection mirror the same
semantic name and keep `Rule` as the single terminal technical-role token:

```text
Canonization: Canon003DtoIsExplicitRule.md
Gating:       Canon003DtoIsExplicitRule.php
```

Canonical PHP class:

```text
Canon003DtoIsExplicitRule
```

## Multiple executable rules

When one canon requires several executable projections, specialization is placed
before the terminal role token:

```text
Canon010ArchitectureMigrationNamespaceRule.php
Canon010ArchitectureMigrationConfigRule.php
Canon010ArchitectureMigrationTestRule.php
```

The family is discoverable by `Canon010*Rule.php`.

Generic rules such as `GateServiceInterfaceMirrorRule` may be reused internally but
do not acquire a `CanonNNN` identity until their declared enforcement coverage
matches the canon projection they claim to implement.

Executable canon-linked PHP rules live under `src/Rule/Canon/<Profile>/`. The mandatory existing inventories are `Common` and `PHP`; additional admitted profile names are `Python`, `TypeScript`, `JavaScript`, and `NodeJS` (a runtime-specific overlay, not a language). No optional profile directory is needed until it owns a rule. Rust remains deferred. The normative document lives in the matching profile, with exactly one primary mirror of the same basename. Additional specialized projections retain the same normative ID and profile. Duplicate normative IDs, orphan projections, mismatched profiles and unknown profile names fail the mirror check. Legacy flat inventories remain supported for existing compatibility fixtures, but must not mix with profiled rules.

Admission of a profile name does not imply implementation, applicability, or automatic rule-set enablement. Keep existing rule sets intact until the language-specific checks and fixtures are ready. A cross-language invariant already covered by a Canon ID must be reviewed for shared normative ownership and evidence coverage before extending its enforcement; do not assign a duplicate normative ID merely to change the parser. Shared implementation infrastructure stays in `src/Rule/Canon/`. Numbered executable projections implement `GateRuleInterface` directly or through shared canon-rule infrastructure.

## Admission boundary

Gating does not turn commodity formatter/static-analysis rules into duplicate Canon identities. PHP-CS-Fixer/PHPCS-style formatting and ordinary PHPStan/Rector-analyzable defects remain industry-tooling concerns. A `CanonNNN...Rule` exists when executable enforcement represents a platform-specific architecture, topology, ownership, lifecycle, or semantic invariant.


## Canon011 Python projection

Canon011 has one normative owner in Common and one registered rule ID,
`canon.011.no_silent_failure`. Its existing PHP scan and findings remain unchanged
when no Python roots are declared. The primary rule delegates to the Python AST
projection only when a selected check has a non-empty
`component.python_source_roots` list of repository-relative production directories.

For example, select Canon011 in a dedicated rule set and pass a profile containing
`{"component":{"python_source_roots":["src/app"]}}`. This is an explicit projection
configuration, not a complete Python component profile. The ordinary PHP profile
contract remains unchanged.

The scanner uses Python 3 (`python3` on Unix, `python` on Windows), isolated mode
and the standard-library AST; it does not import or execute target modules. It
requires readable, non-aliased source roots with at least one Python file.
All .py files under those roots are parsed. Inert exception handlers fail; a
handler whose only active statement returns an empty value warns for contract
review. This is candidate detection, not proof of all possible failure behavior.
Parse, inventory, missing interpreter, timeout or invalid evidence fails the
selected rule. Existing PHP-only consumers do not require Python to execute
Canon011. Python projection tests require an available Python 3 interpreter.
