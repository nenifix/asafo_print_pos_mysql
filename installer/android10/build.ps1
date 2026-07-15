$ErrorActionPreference = 'Stop'

$workspace = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$project = Join-Path $PSScriptRoot 'AsafoPrintPOSAndroid10'
$sdk = Join-Path $workspace '.tools\android\sdk'
$gradle = Join-Path $workspace '.tools\gradle\gradle-8.11.1\bin\gradle.bat'
$php = Join-Path $workspace 'build\windows11-package\php\php.exe'
$phpIni = Join-Path $workspace 'build\windows11-package\php\php.ini'
$database = Join-Path $workspace 'backend\database\database.sqlite'
$catalog = Join-Path $project 'app\src\main\assets\catalog.json'
$release = Join-Path $workspace 'release\android10'

if (-not (Test-Path $gradle)) { throw "Gradle is missing: $gradle" }
if (-not (Test-Path (Join-Path $sdk 'platforms\android-35'))) { throw "Android SDK platform 35 is missing: $sdk" }

& $php -c $phpIni (Join-Path $PSScriptRoot 'export_catalog.php') $database $catalog
if ($LASTEXITCODE -ne 0) { throw 'Catalog export failed.' }

$env:ANDROID_HOME = $sdk
$env:ANDROID_SDK_ROOT = $sdk
& $gradle --no-daemon --project-dir $project clean assembleRelease
if ($LASTEXITCODE -ne 0) { throw 'Android APK build failed.' }

New-Item -ItemType Directory -Force -Path $release | Out-Null
$source = Join-Path $project 'app\build\outputs\apk\release\app-release.apk'
$target = Join-Path $release 'AsafoPrintPOS-Android10-2.0.1-test.apk'
Copy-Item -LiteralPath $source -Destination $target -Force

$apksigner = Join-Path $sdk 'build-tools\35.0.0\apksigner.bat'
& $apksigner verify --verbose --print-certs $target
if ($LASTEXITCODE -ne 0) { throw 'APK signature verification failed.' }

$item = Get-Item $target
$hash = (Get-FileHash $target -Algorithm SHA256).Hash
Write-Output "APK=$target"
Write-Output "BYTES=$($item.Length)"
Write-Output "SHA256=$hash"
