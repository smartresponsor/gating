[CmdletBinding()]
param(
    [string]$WorkspaceRoot = 'D:\PhpstormProjects\www',
    [string]$ArtifactsRoot = 'D:\PhpstormProjects\www\.canon-scanning',
    [switch]$Force,
    [switch]$InstallTask,
    [string]$TaskName = 'SmartResponsor Canon Scan',
    [ValidatePattern('^([01]\d|2[0-3]):[0-5]\d$')]
    [string]$At = '03:00'
)

$ErrorActionPreference = 'Stop'
$GatingPath = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$CanonizationPath = Join-Path $WorkspaceRoot 'Canonization'

if ($InstallTask) {
    $pwsh = (Get-Command pwsh -ErrorAction Stop).Source
    $time = [DateTime]::ParseExact($At, 'HH:mm', [Globalization.CultureInfo]::InvariantCulture)
    $arguments = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`" -WorkspaceRoot `"$WorkspaceRoot`" -ArtifactsRoot `"$ArtifactsRoot`""
    $action = New-ScheduledTaskAction -Execute $pwsh -Argument $arguments -WorkingDirectory $PSScriptRoot
    $trigger = New-ScheduledTaskTrigger -Daily -At $time
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 2)
    $principal = New-ScheduledTaskPrincipal -UserId ([Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Force | Out-Null
    $info = Get-ScheduledTaskInfo -TaskName $TaskName
    Write-Output "Task=$TaskName NextRunTime=$($info.NextRunTime)"
    exit 0
}

$StateRoot = Join-Path $ArtifactsRoot 'state'
$ReportsRoot = Join-Path $ArtifactsRoot 'reports'
$StateFile = Join-Path $StateRoot 'state.json'
New-Item -ItemType Directory -Force -Path $StateRoot, $ReportsRoot | Out-Null

function Get-TextSha256([string]$Text) {
    $sha = [Security.Cryptography.SHA256]::Create()
    try {
        $bytes = [Text.Encoding]::UTF8.GetBytes($Text)
        return ([BitConverter]::ToString($sha.ComputeHash($bytes))).Replace('-', '').ToLowerInvariant()
    } finally { $sha.Dispose() }
}

function Get-RepositoryFingerprint([string]$Path) {
    if (Test-Path -LiteralPath (Join-Path $Path '.git')) {
        $head = (& git -C $Path rev-parse HEAD 2>$null | Select-Object -First 1)
        if (-not $head) { $head = 'no-head' }
        $parts = [Collections.Generic.List[string]]::new()
        $parts.Add("HEAD:$head")
        foreach ($line in @(& git -C $Path status --porcelain=v1 --untracked-files=all 2>$null)) {
            if ([string]::IsNullOrWhiteSpace($line)) { continue }
            $parts.Add("STATUS:$line")
            if ($line.Length -lt 4) { continue }
            $relative = $line.Substring(3).Trim()
            if ($relative.Contains(' -> ')) { $relative = $relative.Split(' -> ')[-1] }
            $file = Join-Path $Path $relative
            if (Test-Path -LiteralPath $file -PathType Leaf) {
                $hash = (Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash.ToLowerInvariant()
                $parts.Add("FILE:${relative}:$hash")
            }
        }
        return Get-TextSha256 (($parts | Sort-Object) -join "`n")
    }
    $composer = Join-Path $Path 'composer.json'
    if (Test-Path -LiteralPath $composer -PathType Leaf) {
        return (Get-FileHash -LiteralPath $composer -Algorithm SHA256).Hash.ToLowerInvariant()
    }
    return 'unversioned'
}

function Get-Classification([string]$Path) {
    $composerPath = Join-Path $Path 'composer.json'
    if (-not (Test-Path -LiteralPath $composerPath -PathType Leaf)) { return $null }
    try { $composer = Get-Content -LiteralPath $composerPath -Raw | ConvertFrom-Json }
    catch { return [ordered]@{ eligible=$false; reason='invalid_composer_json'; signals=@('composer') } }

    $packages = [Collections.Generic.List[string]]::new()
    foreach ($section in @('require','require-dev')) {
        $value = $composer.$section
        if ($null -ne $value) {
            foreach ($property in $value.PSObject.Properties) { $packages.Add($property.Name) }
        }
    }
    $hasPhp = $packages.Contains('php') -or (Test-Path -LiteralPath (Join-Path $Path 'src'))
    $hasSymfonyPackage = @($packages | Where-Object { $_ -like 'symfony/*' }).Count -gt 0
    $hasSymfonyLayout = (Test-Path -LiteralPath (Join-Path $Path 'bin\console')) -or (Test-Path -LiteralPath (Join-Path $Path 'config\bundles.php'))
    $eligible = $hasPhp -and ($hasSymfonyPackage -or $hasSymfonyLayout)
    $signals = @('composer')
    if ($hasPhp) { $signals += 'php' }
    if ($hasSymfonyPackage) { $signals += 'symfony-package' }
    if ($hasSymfonyLayout) { $signals += 'symfony-layout' }
    return [ordered]@{ eligible=$eligible; reason=if ($eligible) {'composer_php_symfony'} else {'not_platform_symfony'}; signals=$signals }
}

if (-not (Test-Path -LiteralPath $WorkspaceRoot -PathType Container)) { throw "Workspace root not found: $WorkspaceRoot" }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { throw 'php was not found on PATH' }

$previous = $null
if (Test-Path -LiteralPath $StateFile -PathType Leaf) {
    try { $previous = Get-Content -LiteralPath $StateFile -Raw | ConvertFrom-Json } catch { $previous = $null }
}
$previousByPath = @{}
if ($null -ne $previous -and $null -ne $previous.repositories) {
    foreach ($item in $previous.repositories) { $previousByPath[$item.path] = $item }
}

$runId = (Get-Date).ToString('yyyyMMdd-HHmmss')
$runRoot = Join-Path $ReportsRoot $runId
$repositoryReports = Join-Path $runRoot 'repositories'
New-Item -ItemType Directory -Force -Path $repositoryReports | Out-Null
$gatingFingerprint = Get-RepositoryFingerprint $GatingPath
$canonFingerprint = if (Test-Path -LiteralPath $CanonizationPath -PathType Container) { Get-RepositoryFingerprint $CanonizationPath } else { 'missing' }
$results = [Collections.Generic.List[object]]::new()

foreach ($directory in @(Get-ChildItem -LiteralPath $WorkspaceRoot -Directory -Force | Sort-Object Name)) {
    if ($directory.Name.StartsWith('.')) { continue }
    $classification = Get-Classification $directory.FullName
    if ($null -eq $classification -or -not $classification.eligible) { continue }

    $repoFingerprint = Get-RepositoryFingerprint $directory.FullName
    $fingerprint = Get-TextSha256 "repo=$repoFingerprint`ngating=$gatingFingerprint`ncanon=$canonFingerprint"
    $old = $previousByPath[$directory.FullName]
    if (-not $Force -and $null -ne $old -and $old.fingerprint -eq $fingerprint) {
        $results.Add([ordered]@{ name=$directory.Name; path=$directory.FullName; signals=$classification.signals; fingerprint=$fingerprint; scan='skipped_unchanged'; status=$old.status; exit_code=$old.exit_code; report=$old.report })
        continue
    }

    $profile = Join-Path $directory.FullName ".gating\profile\component\$($directory.Name.ToLowerInvariant()).yaml"
    if (-not (Test-Path -LiteralPath $profile -PathType Leaf)) {
        $template = Join-Path $directory.FullName '.gating\profile\component\_template.yaml'
        if (Test-Path -LiteralPath $template -PathType Leaf) { $profile = $template }
    }
    if (-not (Test-Path -LiteralPath $profile -PathType Leaf)) {
        $results.Add([ordered]@{ name=$directory.Name; path=$directory.FullName; signals=$classification.signals; fingerprint=$fingerprint; scan='not_executed'; status='missing_gating_profile'; exit_code=2; report=$null })
        continue
    }

    $reportPath = Join-Path $repositoryReports "$($directory.Name -replace '[^A-Za-z0-9._-]','_').json"
    $args = @((Join-Path $GatingPath 'bin\gating'),'check',"--target=$($directory.FullName)","--profile=$profile","--policy-root=$(Join-Path $GatingPath '.gating')","--severity-config=$(Join-Path $GatingPath '.gating\config\severity.yaml')","--report-file=$reportPath",'--format=json')
    & php @args | Out-Null
    $exitCode = $LASTEXITCODE
    $status = switch ($exitCode) { 0 {'passed'} 1 {'failed'} 2 {'usage_error'} default {'internal_error'} }
    $results.Add([ordered]@{ name=$directory.Name; path=$directory.FullName; signals=$classification.signals; fingerprint=$fingerprint; scan='executed'; status=$status; exit_code=$exitCode; report=$reportPath })
}

$summary = [ordered]@{
    eligible=$results.Count
    executed=@($results | Where-Object { $_.scan -eq 'executed' }).Count
    skipped_unchanged=@($results | Where-Object { $_.scan -eq 'skipped_unchanged' }).Count
    passed=@($results | Where-Object { $_.status -eq 'passed' }).Count
    failed=@($results | Where-Object { $_.status -eq 'failed' }).Count
    missing_profile=@($results | Where-Object { $_.status -eq 'missing_gating_profile' }).Count
    errors=@($results | Where-Object { $_.status -in @('usage_error','internal_error') }).Count
}
$payload = [ordered]@{ schema='canon.scanning.run.v1'; run_id=$runId; generated_at=(Get-Date).ToUniversalTime().ToString('o'); workspace=$WorkspaceRoot; gating_fingerprint=$gatingFingerprint; canonization_fingerprint=$canonFingerprint; summary=$summary; repositories=@($results) }
$jsonPath = Join-Path $runRoot 'report.json'
$markdownPath = Join-Path $runRoot 'report.md'
$payload | ConvertTo-Json -Depth 20 | Set-Content -LiteralPath $jsonPath -Encoding UTF8

$md = [Collections.Generic.List[string]]::new()
$md.Add("# Canon scan $runId")
$md.Add('')
$md.Add("Eligible: $($summary.eligible); executed: $($summary.executed); skipped unchanged: $($summary.skipped_unchanged); passed: $($summary.passed); failed: $($summary.failed); missing profile: $($summary.missing_profile); errors: $($summary.errors).")
$md.Add('')
$md.Add('| Repository | Scan | Status | Exit |')
$md.Add('|---|---|---|---:|')
foreach ($item in $results) { $md.Add("| $($item.name) | $($item.scan) | $($item.status) | $($item.exit_code) |") }
$md | Set-Content -LiteralPath $markdownPath -Encoding UTF8

$state = [ordered]@{ schema='canon.scanning.state.v1'; updated_at=(Get-Date).ToUniversalTime().ToString('o'); latest_run=$runId; gating_fingerprint=$gatingFingerprint; canonization_fingerprint=$canonFingerprint; repositories=@($results) }
$state | ConvertTo-Json -Depth 20 | Set-Content -LiteralPath $StateFile -Encoding UTF8
Write-Output "Canon scan ${runId}: eligible=$($summary.eligible) executed=$($summary.executed) skipped=$($summary.skipped_unchanged) passed=$($summary.passed) failed=$($summary.failed) missing_profile=$($summary.missing_profile) errors=$($summary.errors)"
Write-Output "Report: $markdownPath"
if ($summary.errors -gt 0) { exit 3 }
if ($summary.failed -gt 0 -or $summary.missing_profile -gt 0) { exit 1 }
exit 0
