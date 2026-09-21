$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$tracked = @(
    git ls-files -- 'src/*.php' 'src/**/*.php' 'tests/*.php' 'tests/**/*.php' 'bin/gating' '.gating/profile/component/gating.yaml' 'composer.json'
)

if ($LASTEXITCODE -ne 0) {
    throw 'Unable to enumerate tracked Gating namespace surfaces.'
}

foreach ($relative in $tracked) {
    if ([string]::IsNullOrWhiteSpace($relative)) {
        continue
    }

    $path = Join-Path $root $relative
    if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
        continue
    }

    $text = [System.IO.File]::ReadAllText($path)
    $updated = $text.Replace('Gating\\Gate', 'App\\Gating')
    $updated = $updated.Replace('Gating\Gate', 'App\Gating')

    if ($updated -cne $text) {
        [System.IO.File]::WriteAllText($path, $updated, [System.Text.UTF8Encoding]::new($false))
    }
}

$remaining = @(
    git grep -n -I --full-name -- 'Gating\\Gate' -- src tests bin .gating/profile/component/gating.yaml composer.json 2>$null
)

if ($LASTEXITCODE -eq 0 -and $remaining.Count -gt 0) {
    throw "Legacy tracked namespace references remain: $($remaining -join '; ')"
}

Write-Host 'Canonical App\Gating namespace migration applied to tracked runtime surfaces.'
