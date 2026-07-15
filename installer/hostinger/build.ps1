$ErrorActionPreference = 'Stop'

$workspace = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$frontend = Join-Path $workspace 'frontend'
$backend = Join-Path $workspace 'backend'
$release = Join-Path $workspace 'release\hostinger'
$name = 'AsafoPrintPOS-Hostinger-2.0.1'
$stage = Join-Path (Join-Path $workspace 'build') ("hostinger-package-" + [Guid]::NewGuid().ToString('N'))
$zip = Join-Path $release "$name.zip"

Push-Location $frontend
try {
    & npm.cmd run build
    if ($LASTEXITCODE -ne 0) { throw 'Frontend build failed.' }
} finally {
    Pop-Location
}

New-Item -ItemType Directory -Force -Path $release | Out-Null
$exclude = @('.env', '.env.example', 'database.sqlite', 'vendor', 'tests')
New-Item -ItemType Directory -Force -Path $stage | Out-Null
Get-ChildItem -LiteralPath $backend -Force | Where-Object { $_.Name -notin $exclude } | ForEach-Object {
    Copy-Item -LiteralPath $_.FullName -Destination $stage -Recurse -Force
}

Remove-Item -LiteralPath (Join-Path $stage 'storage\logs') -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path (Join-Path $stage 'storage\logs') | Out-Null
Get-ChildItem -Path (Join-Path $stage 'bootstrap\cache\*.php') -File -ErrorAction SilentlyContinue | Remove-Item -Force
Remove-Item -LiteralPath (Join-Path $stage 'database\database.sqlite') -Force -ErrorAction SilentlyContinue
Remove-Item -LiteralPath (Join-Path $stage 'public\app') -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path (Join-Path $stage 'public\app') | Out-Null
Copy-Item -Path (Join-Path $frontend 'dist\*') -Destination (Join-Path $stage 'public\app') -Recurse -Force
Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'DEPLOY_HOSTINGER.md') -Destination (Join-Path $stage 'DEPLOY_HOSTINGER.md') -Force
Copy-Item -LiteralPath (Join-Path $backend '.env.example') -Destination (Join-Path $stage '.env.example') -Force

if (Test-Path -LiteralPath $zip) { Remove-Item -LiteralPath $zip -Force }
Compress-Archive -Path (Join-Path $stage '*') -DestinationPath $zip -CompressionLevel Optimal

$item = Get-Item -LiteralPath $zip
Write-Output "ZIP=$zip"
Write-Output "BYTES=$($item.Length)"
Write-Output "SHA256=$((Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash)"
