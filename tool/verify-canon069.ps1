param(
    [Parameter(Mandatory = $true)]
    [string]$TargetPath
)
$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$target = (Resolve-Path $TargetPath).Path
& php (Join-Path $repoRoot 'bin/gating') check "--target=$target" "--rule-set=$(Join-Path $repoRoot '.gating/profile/rule-set/strict.yaml')"
exit $LASTEXITCODE
