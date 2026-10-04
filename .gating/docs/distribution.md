# Gating Distribution Model

Gating is distributed as the Composer package `gating/gate`. Canonical development consumers declare it in `require-dev` and resolve the sibling `../Gating` repository with `options.symlink: true`, so local rule and runtime changes are immediately visible without copying files.

Production metadata declares the same package identity without a filesystem path repository.

The owner package exposes `bin/gating`. Consumer Composer scripts execute the installed package through `vendor/bin/gating` and include `@gate` in the aggregate `quality` script.

Consumer-local `.gating/` is generated artifact state only. It may contain reports, evidence, cache data, checksums, or other generated artifacts. It must never contain a mirrored Gating runtime, source tree, Composer package, policy/configuration tree, or executable wrapper.

The owner `Gating/.gating/` tree is the canonical policy/tooling surface used by the Gating producer itself and by orchestration such as CanonScanning.

The executable contract remains target-driven:

```bash
php bin/gating check --target=/path/to/component --profile=.gating/profile/component/name.yaml
```

For a consumer-local invocation, use its Composer-installed executable:

```bash
vendor/bin/gating check --target=.
```

The gate must not hardcode consumer-local copies of the engine or depend on workstation mirror topology.
