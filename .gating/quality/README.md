Quality checks are deep analyzers and refactoring tools (phpstan, rector, etc).

They may require dependencies (composer install). Gate should run these in "full" mode or dedicated CI jobs.

Inspecting is a separate platform-owned external quality/architecture analysis engine. It is not a Composer/runtime dependency of target repositories and is not executed by the repository-local Gating quality runner. Autonomous RC and CanonScanning/nightly orchestration must use an evidence-first Inspecting contract: consume fresh persisted Inspecting evidence for the current verification fingerprint before considering any new run, do not duplicate an unchanged upstream verification pass, and re-run Inspecting only after relevant remediation or when the supplied evidence is missing or stale. A target repository having no direct source or Composer reference to Inspecting is expected and must not be used to skip that verification contour.
