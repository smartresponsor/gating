# Gating Gate

Gating is the executable Smart Responsor ecosystem gate.

Canonical naming:

- repository: `Gating`
- component runtime: `src/`
- consumer config surface: `.gating/`
- Composer package: `gating/gate`
- Symfony Console CLI entrypoint: `bin/gating`

The package is Symfony-oriented and starts as a standalone Symfony Console tooling package, not as a Symfony web application. The first responsibility remains repository and component validation.

## Boundary

- `policy/` describes what is accepted.
- `profile/` provides component-specific values.
- `schema/` defines machine-readable result/report/evidence contracts.
- `report/` and `evidence/` store generated output.
- `gate.sh` and `gate.ps1` preserve the existing shell gate.
- `bin/gating` is the package-level CLI entrypoint.
- `.gating/` remains the consumer-facing configuration surface for repository-specific policy data.

## Responsibility

Gating consolidates repeated local checks into one executable platform standard. Local component tools may remain as thin wrappers while the shared policy and checks mature.

Gating should stay decoupled from individual ecosystem components. Component-specific values belong in profiles/policy, not in hardcoded rule logic.
