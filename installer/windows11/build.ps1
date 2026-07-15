$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$staging = Join-Path $root 'build\windows11-package'
$work = Join-Path $root 'build\windows11-work'
$release = Join-Path $root 'release\windows11'
$php = Join-Path $root '.tools\php\php.exe'
$python = Join-Path $root 'venv\Scripts\python.exe'
$iscc = 'C:\Program Files (x86)\Inno Setup 6\ISCC.exe'

foreach ($target in @($staging, $work, $release)) {
    $absolute = [IO.Path]::GetFullPath($target)
    if (-not $absolute.StartsWith($root, [StringComparison]::OrdinalIgnoreCase)) {
        throw "Unsafe build target: $absolute"
    }
    if (Test-Path -LiteralPath $absolute) {
        Remove-Item -LiteralPath $absolute -Recurse -Force
    }
    New-Item -ItemType Directory -Path $absolute -Force | Out-Null
}

Push-Location (Join-Path $root 'frontend')
try {
    $env:VITE_BASE = '/app/'
    $env:VITE_BACKEND_URL = 'http://127.0.0.1:8088/admin'
    & npm.cmd run build
    if ($LASTEXITCODE -ne 0) { throw 'Frontend production build failed.' }
} finally {
    Remove-Item Env:VITE_BASE -ErrorAction SilentlyContinue
    Remove-Item Env:VITE_BACKEND_URL -ErrorAction SilentlyContinue
    Pop-Location
}

$seed = Join-Path $work 'seed.sqlite'
$liveDb = Join-Path $root 'backend\database\database.sqlite'
& $php (Join-Path $PSScriptRoot 'make_seed.php') $liveDb $seed
if ($LASTEXITCODE -ne 0) { throw 'Current catalog export failed.' }

$backendDestination = Join-Path $staging 'backend'
New-Item -ItemType Directory -Path $backendDestination -Force | Out-Null
$null = robocopy (Join-Path $root 'backend') $backendDestination /E /MT:32 /R:2 /W:1 /NFL /NDL /NJH /NJS /XD tests node_modules .git /XF .env .env.example database.sqlite '*.log'
if ($LASTEXITCODE -ge 8) { throw "Backend staging failed with robocopy code $LASTEXITCODE." }
Remove-Item -LiteralPath (Join-Path $backendDestination 'public\app') -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Path (Join-Path $backendDestination 'public\app') -Force | Out-Null
Copy-Item -Path (Join-Path $root 'frontend\dist\*') -Destination (Join-Path $backendDestination 'public\app') -Recurse -Force
Copy-Item -LiteralPath $seed -Destination (Join-Path $backendDestination 'database\seed.sqlite') -Force
Copy-Item -LiteralPath (Join-Path $PSScriptRoot '.env.windows') -Destination (Join-Path $backendDestination '.env.windows') -Force

Copy-Item -LiteralPath (Join-Path $root '.tools\php') -Destination (Join-Path $staging 'php') -Recurse -Force

& $python -m PyInstaller --noconfirm --clean --onefile --windowed `
    --name 'Asafo Print POS' `
    --icon (Join-Path $root 'installer\asafo_pos.ico') `
    --distpath $staging `
    --workpath (Join-Path $work 'pyinstaller') `
    --specpath $work `
    (Join-Path $PSScriptRoot 'launcher.py')
if ($LASTEXITCODE -ne 0) { throw 'Windows launcher build failed.' }

if (-not (Test-Path -LiteralPath $iscc)) {
    throw 'Inno Setup 6 is required. Install package JRSoftware.InnoSetup and run this build again.'
}
& $iscc (Join-Path $PSScriptRoot 'AsafoPrintPOS-Windows11.iss')
if ($LASTEXITCODE -ne 0) { throw 'Windows installer compilation failed.' }

$installer = Get-ChildItem $release -Filter '*.exe' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
Write-Host "Windows 11 installer created: $($installer.FullName)" -ForegroundColor Green
