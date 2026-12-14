# Canon Rule Contract

Canonization owns normative architecture rules. Gating owns executable
enforcement of those rules.

## Identity

The stable cross-repository foreign key is `CanonNNN`.

The normative document and its independent executable rule mirror the same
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

When one canon requires several independently registered executable rules, specialization is placed
before the terminal role token:

```text
Canon010ArchitectureMigrationNamespaceRule.php
Canon010ArchitectureMigrationConfigRule.php
Canon010ArchitectureMigrationTestRule.php
```

The family is discoverable by `Canon010*Rule.php`.

Generic rules such as `GateServiceInterfaceMirrorRule` may be reused internally but
do not acquire a `CanonNNN` identity until their declared enforcement coverage
matches the normative requirement they claim to enforce.

Executable canon-linked PHP rules live under `src/Rule/Canon/<Profile>/`. The mandatory existing inventories are `Common` and `PHP`; additional admitted profile names are `Python`, `TypeScript`, `JavaScript`, and `NodeJS` (a runtime-specific overlay, not a language). No optional profile directory is needed until it owns a rule. Rust remains deferred. A stack-specific normative document has its executable rule in the matching profile. A shared Common document may declare `gating_profiles` in its Evidence Contract: every listed stack must own an independent exact-basename executable rule. No Common composite dispatcher is permitted for that mapping. A genuine stack-independent Common check stays in Common. Each independent rule has a unique registered execution ID; the normative Canon ID is the shared foreign key, not an execution ID alias. Duplicate normative IDs, orphan rules, undeclared profiles and unknown profile names fail the mirror check. Legacy flat inventories remain supported for existing compatibility fixtures, but must not mix with profiled rules.

Admission of a profile name does not imply implementation, applicability, or automatic rule-set enablement. Keep existing rule sets intact until the language-specific checks and fixtures are ready. A cross-language invariant already covered by a Canon ID must be reviewed for shared normative ownership and evidence coverage before extending its enforcement; do not assign a duplicate normative ID merely to change the parser. Shared implementation infrastructure stays in `src/Rule/Canon/`. Numbered executable projections implement `GateRuleInterface` directly or through shared canon-rule infrastructure.

## Admission boundary

Gating does not turn commodity formatter/static-analysis rules into duplicate Canon identities. PHP-CS-Fixer/PHPCS-style formatting and ordinary PHPStan/Rector-analyzable defects remain industry-tooling concerns. A `CanonNNN...Rule` exists when executable enforcement represents a platform-specific architecture, topology, ownership, lifecycle, or semantic invariant.


## Canon011 independent stack rules

Canon011 has one normative owner in Common and two independent registry entries:

- PHP: `canon.011.no_silent_failure` (the original ID and implementation).
- Python: `canon.011.python.no_silent_failure`.

Select either rule or both in a rule set. Neither invokes the other. The initial
Python rule set is `.gating/profile/rule-set/python.yaml`. The historical
empty-list selection does not implicitly activate the new Python rule; existing
named PHP rule sets are unchanged. The Python rule requires a non-empty
`component.python_source_roots` list of repository-relative production directories,
for example `{"component":{"python_source_roots":["src/app"]}}`.
This is not a complete Python component profile. A selected Python rule without
valid roots fails rather than silently skipping.

The scanner uses Python 3 (`python3` on Unix, `python` on Windows), isolated mode
and the standard-library AST; it does not import or execute target modules. It
requires readable, non-aliased source roots with at least one Python file.
All .py files under those roots are parsed. Inert exception handlers fail; a
handler whose only active statement returns an empty value warns for contract
review. This is candidate detection, not proof of all possible failure behavior.
Parse, inventory, missing interpreter, timeout or invalid evidence fails the
selected rule. Existing PHP-only consumers do not require Python to execute
Canon011. Python rule tests require an available Python 3 interpreter.

## Canon012 typed-boundary inspection evidence

Four advisory detectors have moved to Inspecting (PR #29). Select
php-typed-boundary, python-typed-boundary, typescript-typed-boundary or
javascript-typed-boundary there. Configure explicit internal roots in
the target's .inspecting-typed-boundary.json, mapping legacy PHP role
names to src/<role> and preserving the other repository-relative roots.
The active normative identity remains in Canonization; deterministic coverage is pending. Configured incomplete evidence is
an inspection error, not an architecture violation.

## Canon001 independent stack rules

The original PHP rule and ID remain unchanged. Python registers
`canon.001.python.technical_role_first` and uses the declared
`component.python_source_roots` as production package boundaries.
It checks paths only, without opening target file bodies. A known role as
first package-relative token passes; a known role behind an unknown first
token fails; an unknown first role without that evidence warns for review.
Root `__init__.py`, `__main__.py` and `__version__.py` are structural module
exceptions, not claims about their contents. Roles may be singular snake_case
directories or terminal modules; no artificial classes or empty folders.
Overlapping or individually empty package roots, aliases and inventory
errors fail. The vocabulary is an initial reviewable catalog, not an
exhaustive ontology. Canon004 and Canon006 are separate rules.

## Canon019 independent stack rules

PHP retains its original ID and implementation. Python registers
`canon.019.python.no_alternative_layer_taxonomy` and independently checks
direct directory children of `component.python_source_roots`.
The forbidden layer words are domain, application, infrastructure, port,
adapter and adaptor, including plural and case variants. Empty forbidden
directories are findings too. Deeper contextual directories and terminal
modules are not rejected by this path-only rule. This is not a semantic
classification of those modules or a replacement for Canon001. Invalid,
overlapping, inaccessible, aliased or individually empty package scopes
fail. No target file bodies are read and no other rule is executed.

## Canon004 independent subject placement

Technical role first, followed directly by optional meaningful business context.
No mandatory intermediate technical direction or numeric minimum depth. Operation/Operations directory tokens are prohibited without exception in selected production source paths, case-insensitively; terminal class and module names are unaffected.
PHP retains its existing ID and Doctrine Entity suffix/depth checks.
Python, TypeScript and JavaScript have independent IDs and select only their
own declared source extensions and roots (`python_source_roots`,
`typescript_source_roots`, `javascript_source_roots`). Declare
`subject_tokens` or `subject_prefix` using actual component vocabulary.
The new stack rules share path inventory only, not another rule's execution.
Unknown subject vocabulary skips only after inventory validation and the unconditional Operation/Operations directory check. NodeJS selects
its actual source language rule; this is not a NodeJS lifecycle invariant.
Canon005 retains semantic review of redundant or meaningless grouping.

## Canon006 independent dominant technical role

The original PHP ID, implementation and behavior remain unchanged.
Python examines explicit module-name role tokens and top-level AST class
names; TypeScript and JavaScript inspect module filenames and top-level
class AST names, including direct variable-bound class expressions. The checks accept native functions and modules
without mandatory repetition of the role. Explicit module role tokens must precede context: builder_invoice.py, builder.invoice.ts, builderInvoice.js. A suffix-only role fails even under a matching root. PHP and Python class suffix conventions remain unchanged. Known conflicting role roots fail; compound
role names or unknown roots with explicit role tokens are review candidates.
Flat modules are not classified as directory mismatches; Canon001 is separate.
Each rule selects its own source roots and extensions, has its own ID and
does not invoke another stack's rule. Python parses source without execution;
invalid Python syntax fails. TS/JS reported parser diagnostics, unavailable
parser and incomplete evidence also fail. JS/TS class role prefixes/suffixes
are location evidence, not a new class naming convention. No inference
from nested declarations, interfaces, function names or behavior. NodeJS
uses its source language.

## Canon001 and Canon019 independent TypeScript and JavaScript rules

The respective TS and JS rules have independent execution IDs and select
only their own explicit production source roots and file extensions.
Canon001 examines first role directory tokens and explicit leading role
tokens of flat modules; subject-first known role evidence fails, unknown
roles warn, and root index/main modules are path-only structural exceptions.
The initial vocabulary includes explicit frontend technical responsibilities.
Canon019 separately checks direct root directories (including empty ones)
for competing architecture layers, case-insensitive singular/plural.
Neither rule reads source bodies or invokes another rule. The PHP and Python
rules are unchanged. The path inventory is neutral shared utility only.

## Independent ECMAScript AST rules: Canon011

Install the Gating-owned parser once in the Gating checkout/package:
`npm ci --prefix src/Parser/JavaScript --ignore-scripts --no-audit --no-fund`.
Node 22+ and the locked TypeScript 5.9.3 compiler parser are required for
these opt-in AST rules (Canon006/011 for JS and TS). PHP/Python execution has no Node prerequisite.
No install is performed by a rule. The runner passes bounded source data
over stdin, removes NODE_OPTIONS/NODE_PATH, and uses only the parser
installed alongside the Gating-owned scripts. It never executes consumer
code, tsconfig, plugins or consumer dependencies. Missing parser, invalid
scope, reported parse diagnostics or incomplete evidence fail. This is
not a complete language grammar/type-check qualification.

Canon011 TS/JS independently inspect catch clauses and direct syntactic
.catch callbacks. Inert catch clauses fail; empty returns and silent
callback candidates warn. The AST parser is shared utility only; no rule
dispatches another rule. Typed-boundary inspection is now owned by Inspecting.

## Installed consumer entry point and parser provisioning

For a Composer consumer, invoke the generated proxy `php vendor/bin/gating`.
It uses the consumer's Composer autoloader and the policy files packaged with
Gating. A mirrored installation does not require a nested Composer vendor
directory inside `vendor/gating/gate`. A direct Gating checkout continues to
use its own `vendor/autoload.php`.

For a consumer with the default Composer vendor directory, explicitly provision
the optional Gating-owned AST parser after installing or updating Gating:

```sh
npm ci --prefix vendor/gating/gate/src/Parser/JavaScript --ignore-scripts --no-audit --no-fund
php vendor/bin/gating check --target=. --profile=path/to/profile.yaml --rule-set=vendor/gating/gate/.gating/profile/rule-set/typescript.yaml
```

Use `javascript.yaml` for JavaScript, and replace the vendor path if the
consumer configures a different Composer vendor directory. In an offline
environment with the locked tarball in the npm cache, add `--offline`.
Do not provision dependencies implicitly inside a check or from a consumer's
own Node dependencies. For a symlinked Composer path installation, the parser
is provisioned in the linked Gating checkout; coordinate that explicitly.
Parser absence fails selected JS/TS Canon006/011 checks rather than
silently reducing coverage. PHP/Python and path-only checks remain independent.
A Composer update/reinstall of a mirrored package may remove the provisioned
parser; repeat the explicit installation as part of consumer setup.


## Independent Canon005 directory semantics candidates

PHP behavior remains unchanged. The independent Python, TypeScript and
JavaScript rules use their own explicit production source roots and
extensions. Known ceremonial sequences match complete directory tokens
case-insensitively and retain PHP's failed status with warning severity.
Adjacent repeated directory tokens are advisory warnings. Neither
single-file folders nor a meaningful direct business context is penalized.
No minimum depth, no body reads, no cross-rule invocation. Invalid or
incomplete inventory fails at error severity. Canon004 separately prohibits
Operation/Operations; this check does not waive that prohibition.


## Independent Canon009 private Host imports

Configure private module prefixes separately as component.python_host_modules,
component.typescript_host_modules and component.javascript_host_modules, using
explicit production source roots. Missing/empty vocabulary skips; invalid
nonempty vocabulary or configured incomplete evidence fails. Prefix matching
is case-sensitive on full dot/slash segments. Python absolute imports and
qualified from-import members, TS/JS imports/re-exports/import-equals/import
types and literal import() are hard evidence; Python syntactic dynamic import
calls and TS/JS require() are review candidates. Public declared shared
packages are not inherently forbidden. Relative/aliased/computed import
resolution, dependency manifests, filesystem coupling and transitive
dependency closure are not covered. Existing PHP behavior remains unchanged.
The shared parser is infrastructure only. No cross-rule execution.


## Canon015 tooling architecture inspection evidence

The four advisory executors have been retired after independent Inspecting
destination qualification (PR #28). Select php-tooling, python-tooling,
typescript-tooling or javascript-tooling in Inspecting. The original
Canon015 identity remains active in Canonization with deterministic coverage pending. No deterministic runtime dependency rule replaces the
heuristics. External custom rule selectors require migration; Inspecting's
ECMAScript parser must be provisioned explicitly.

## Deterministic enforcement / Inspecting extraction

Canonization owns objective invariants; applicable Gating rules must
ultimately return PASS or FAIL. Inspecting owns ambiguous quality and
architecture candidates with severity, confidence, evidence and remediation.
The migration register is `docs/canon-inspection-migration-inventory.md`.
Preserve advisory checks and tests until independent Inspecting analyzers
are qualified; do not discard findings or promote guesses into failures.
Explicit existing canon.* failed/error results cannot be demoted by
reporting severity or suppression. Other legacy behavior remains during
the staged cutover. No new advisory Gating rules should be admitted.

Canon014 remains an active owner rule after qualified Inspecting PR #27; deterministic Gating coverage is pending. Its size heuristic is no longer registered in Gating. Custom consumers must select Inspecting analyzer php-executable-responsibility rather than the former canon.014.executable_responsibility rule; non-default thresholds require explicit migration.

Canon016 remains an active owner rule after qualified Inspecting PR #30. Select php-compatibility-lifecycle in Inspecting; deterministic Gating coverage is pending. Filename and text markers are advisory evidence, not a mandatory lifecycle schema. External selectors require migration.


## Owner norm preservation and explicit coverage debt

Canonization retains owner-authored architecture rules even when there is
no qualified deterministic executor. The previous retirement decisions
for Canon012/014/015/016 are superseded: their original normative
requirements are restored, their advisory implementations remain in
Inspecting. A pending coverage contract declares `gating_coverage: pending`
and a nonempty unique list of `inspection_analyzers`, with reasoning
candidates_only and no gating_profiles. A pending identity cannot have
a Gating executable projection until deterministic coverage is admitted.
Missing mirrors without explicit metadata still fail; duplicate identities,
invalid metadata and orphan executors still fail. Structural mirror PASS
does not establish compliance or analyzer availability; pending IDs are
listed as coverage debt. Additional mappings require owner review. Canon021
and other existing normative rules remain unchanged.
