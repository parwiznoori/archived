# Compatible with Windows PowerShell 5.1 and PowerShell 7.
$ErrorActionPreference = 'Stop'

$repo = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$graphify = (Get-Command graphify -CommandType Application -ErrorAction SilentlyContinue).Source
if (-not $graphify) {
    $graphify = Join-Path $env:USERPROFILE '.local/bin/graphify.exe'
    if (-not (Test-Path -LiteralPath $graphify -PathType Leaf)) {
        throw 'Install Graphify with: uv tool install --python 3.13 graphifyy==0.9.134'
    }
}

$output = Join-Path $repo 'graphify-out'
if (Test-Path -LiteralPath $output) {
    $existing = Get-Item -LiteralPath $output -Force
    if (-not $existing.PSIsContainer -or ($existing.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'graphify-out must be a regular directory inside the repository.'
    }
}

$sourcePatterns = @(
    'app/*.php', 'routes/*.php', 'database/migrations/*.php', 'resources/views/*.blade.php',
    'resources/assets/js/*.js', 'resources/assets/js/*.vue', 'tests/*.php'
)
$paths = git -C $repo -c core.quotePath=false ls-files --cached --deduplicate -- @sourcePatterns
if ($LASTEXITCODE -ne 0) {
    throw 'Unable to list tracked source files.'
}
$paths = @($paths | Where-Object { $_ -and $_ -notmatch '\.min\.js$' })
if ($paths.Count -eq 0) {
    throw 'No tracked source files match the archive graph allowlist.'
}

$tempRoot = (Resolve-Path -LiteralPath ([IO.Path]::GetTempPath())).Path
$stage = Join-Path $tempRoot ('archive-graph-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $stage | Out-Null
try {
    $checkedDirectories = [Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
    foreach ($path in $paths) {
        if ($path -match '(^|/)\.\.?(/|$)|[:\\]' -or [IO.Path]::IsPathRooted($path)) {
            throw 'Unexpected path in tracked source list.'
        }
        $parent = Split-Path -Parent $path
        while ($parent -and $checkedDirectories.Add($parent)) {
            $directory = Get-Item -LiteralPath (Join-Path $repo $parent) -Force -ErrorAction SilentlyContinue
            if (-not $directory) { break }
            if (-not $directory.PSIsContainer -or ($directory.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
                throw "Source path uses a linked or invalid directory: $parent"
            }
            $parent = Split-Path -Parent $parent
        }

        $source = Get-Item -LiteralPath (Join-Path $repo $path) -Force -ErrorAction SilentlyContinue
        if (-not $source) { continue }
        if ($source.PSIsContainer -or ($source.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
            throw "Source path is not a regular file: $path"
        }
        $copy = Join-Path $stage $path
        [IO.Directory]::CreateDirectory((Split-Path -Parent $copy)) | Out-Null
        Copy-Item -LiteralPath $source.FullName -Destination $copy
    }

    Push-Location -LiteralPath $stage
    try {
        & $graphify extract . --code-only --no-cluster
        if ($LASTEXITCODE -ne 0) { throw 'Graphify AST extraction failed.' }
        & $graphify cluster-only . --no-viz --no-label
        if ($LASTEXITCODE -ne 0) { throw 'Graphify clustering failed.' }
    } finally {
        Pop-Location
    }

    $artifacts = 'graph.json', 'GRAPH_REPORT.md'
    foreach ($artifact in $artifacts) {
        if (-not (Test-Path -LiteralPath (Join-Path $stage "graphify-out/$artifact") -PathType Leaf)) {
            throw "Graphify did not generate $artifact."
        }
        $target = Join-Path $output $artifact
        if ((Test-Path -LiteralPath $target) -and
            ((Get-Item -LiteralPath $target -Force).Attributes -band ([IO.FileAttributes]::ReparsePoint -bor [IO.FileAttributes]::Directory))) {
            throw "Graph output must be a regular file: $target"
        }
    }
    [IO.Directory]::CreateDirectory($output) | Out-Null
    foreach ($artifact in $artifacts) {
        Copy-Item -LiteralPath (Join-Path $stage "graphify-out/$artifact") -Destination (Join-Path $output $artifact) -Force
    }
    Write-Output "Archive graph saved to $output"
} finally {
    $resolvedStage = (Resolve-Path -LiteralPath $stage).Path
    if ((Split-Path -Parent $resolvedStage) -ne $tempRoot.TrimEnd('\', '/') -or
        (Split-Path -Leaf $resolvedStage) -notmatch '^archive-graph-[a-f0-9]{32}$' -or
        ((Get-Item -LiteralPath $resolvedStage -Force).Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'Temporary graph path failed validation.'
    }
    Remove-Item -LiteralPath $resolvedStage -Recurse -Force
}
