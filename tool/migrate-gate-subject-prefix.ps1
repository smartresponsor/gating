$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$sourceFiles = Get-ChildItem -LiteralPath (Join-Path $root 'src') -Recurse -File -Filter '*.php'
$map = [ordered]@{}

foreach ($file in $sourceFiles) {
    $text = [System.IO.File]::ReadAllText($file.FullName)
    $match = [regex]::Match($text, '(?m)^(?:abstract\s+|final\s+|readonly\s+)*(?:class|interface|trait|enum)\s+([A-Za-z_][A-Za-z0-9_]*)')
    if (-not $match.Success) {
        continue
    }

    $old = $match.Groups[1].Value
    if ($old.StartsWith('Gate')) {
        continue
    }
    if ($old -match '^Canon\d{3}[A-Z][A-Za-z0-9]*Rule$') {
        continue
    }

    $new = switch ($old) {
        'GatingApplication' { 'GateApplication'; break }
        'GatingRunner' { 'GateRunner'; break }
        default { 'Gate' + $old }
    }

    if ($map.Contains($old)) {
        throw "Duplicate local declaration mapping for $old."
    }

    $map[$old] = $new
}

$targets = @()
foreach ($directory in @('src', 'tests', 'docs')) {
    $path = Join-Path $root $directory
    if (Test-Path -LiteralPath $path -PathType Container) {
        $targets += Get-ChildItem -LiteralPath $path -Recurse -File | Where-Object {
            $_.Extension -in @('.php', '.md', '.adoc', '.yaml', '.yml', '.json', '.xml')
        }
    }
}
foreach ($relative in @('bin/gating', 'composer.json', 'README.md', '.gating/profile/component/gating.yaml')) {
    $path = Join-Path $root $relative
    if (Test-Path -LiteralPath $path -PathType Leaf) {
        $targets += Get-Item -LiteralPath $path
    }
}
$targets = $targets | Sort-Object -Property FullName -Unique

foreach ($entry in ($map.GetEnumerator() | Sort-Object { $_.Key.Length } -Descending)) {
    $pattern = '\b' + [regex]::Escape($entry.Key) + '\b'
    foreach ($target in $targets) {
        $text = [System.IO.File]::ReadAllText($target.FullName)
        $updated = [regex]::Replace($text, $pattern, $entry.Value)
        if ($updated -cne $text) {
            [System.IO.File]::WriteAllText($target.FullName, $updated, [System.Text.UTF8Encoding]::new($false))
        }
    }
}

foreach ($file in $sourceFiles) {
    $base = [System.IO.Path]::GetFileNameWithoutExtension($file.Name)
    if (-not $map.Contains($base)) {
        continue
    }

    $destination = Join-Path $file.DirectoryName ($map[$base] + '.php')
    if (Test-Path -LiteralPath $destination) {
        throw "Destination already exists: $destination"
    }

    Move-Item -LiteralPath $file.FullName -Destination $destination
}

Write-Host ("Canonical Gate subject-prefix migration applied to {0} production types." -f $map.Count)
