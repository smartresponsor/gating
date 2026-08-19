param(
  [Parameter(Mandatory = $false)]
  [string]$RepoRoot = "."
)

$policyPath = $env:GATE_GITIGNORE_POLICY
if ([string]::IsNullOrWhiteSpace($policyPath)) {
  $policyPath = Join-Path $RepoRoot ".gating/policy/acceptable/gitignore-template.yml"
}

if (!(Test-Path -LiteralPath $policyPath)) {
  Write-Host ".gitignore template FAILED:`n"
  Write-Host " - missing policy: $policyPath"
  exit 3
}

# Policy is JSON (valid YAML).
$policyJson = Get-Content -LiteralPath $policyPath -Raw -Encoding UTF8
$policy = $policyJson | ConvertFrom-Json

$gitignorePath = Join-Path $RepoRoot ".gitignore"
if (!(Test-Path -LiteralPath $gitignorePath)) {
  Write-Host ".gitignore template FAILED:`n"
  Write-Host " - missing: .gitignore`n"
  exit 3
}

# Normalize existing lines to avoid CRLF differences and trailing whitespace noise.
$rawLines = Get-Content -LiteralPath $gitignorePath -Encoding UTF8
$lines = @()
foreach ($l in $rawLines) { $lines += ($l.TrimEnd()) }

$missing = New-Object System.Collections.Generic.List[string]

foreach ($reqRaw in $policy.template.required) {
  $req = ([string]$reqRaw).TrimEnd()
  $found = $false
  foreach ($l in $lines) {
    if ($l -ceq $req) { $found = $true; break }
  }
  if (-not $found) { $missing.Add($req) }
}

if ($missing.Count -gt 0) {
  Write-Host ".gitignore template FAILED:`n"
  foreach ($m in $missing) {
    Write-Host " - missing: $m`n"
  }

  # Emit a single idempotent fix suggestion (avoid duplicate appends).
  $payload = [ordered]@{
    op   = "file.ensure_lines"
    level = "error"
    path = ".gitignore"
    lines = @($missing)
    note = "gate suggestion"
  }
  $report = [ordered]@{
    op   = "report.print"
    level = "warn"
    text = "Suggested: ensure missing .gitignore template lines (idempotent; no duplicates)"
    note = "gate hint"
  }

  $payload | ConvertTo-Json -Compress | Write-Output
  $report  | ConvertTo-Json -Compress | Write-Output

  exit 3
}

Write-Host ".gitignore template OK"
exit 0