# Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp
param(
  [Parameter(Mandatory=$false)]
  [Alias('Path')]
  [string]$RepoRoot = $PSScriptRoot,

  [Parameter(ValueFromRemainingArguments=$true)]
  [string[]]$RemainingArgs
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root = (Resolve-Path -Path $RepoRoot).Path
$gatingBin = Join-Path $root 'bin\gating'

if (-not (Test-Path -LiteralPath $gatingBin -PathType Leaf)) {
  throw "[gating] missing bin/gating under $root"
}

if ($RemainingArgs -and ($RemainingArgs[0] -in @('help', '--help', '-h'))) {
  php $gatingBin help
  exit $LASTEXITCODE
}

php $gatingBin check --target=$root
exit $LASTEXITCODE
