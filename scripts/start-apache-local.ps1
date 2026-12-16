param([switch] $OpenBrowser)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$laragonRoot = Split-Path (Split-Path $projectPath -Parent) -Parent
$laragonExe = Join-Path $laragonRoot 'laragon.exe'
$iniPath = Join-Path $laragonRoot 'usr\laragon.ini'
$logPath = Join-Path $projectPath 'build\apache-startup.log'
$siteUrl = 'http://localhost:8080/'
# This process checks only a loopback site; do not send local requests through a system proxy.
[Net.WebRequest]::DefaultWebProxy = [Net.WebProxy]::new()

function Write-StartupLog([string] $Message) {
    Add-Content -LiteralPath $logPath -Value ('{0:yyyy-MM-dd HH:mm:ss} {1}' -f (Get-Date), $Message)
}

function Enable-LaragonAutoStart {
    # Update only the preferences section; preserve selected PHP/database versions.
    $ini = [IO.File]::ReadAllText($iniPath)
    $section = [regex]::Match($ini, '(?ms)^\[preferences\][^\r\n]*\r?\n.*?(?=^\[|\z)')
    if (-not $section.Success) { throw 'Bagian preferences Laragon tidak ditemukan.' }
    $preferences = $section.Value
    foreach ($setting in @('AutoStart')) {
        if ([regex]::IsMatch($preferences, '(?m)^' + $setting + '=')) {
            $preferences = [regex]::Replace($preferences, '(?m)^' + $setting + '=[^\r\n]*', $setting + '=1')
        } else {
            $preferences = $preferences.TrimEnd() + "`r`n" + $setting + "=1`r`n`r`n"
        }
    }
    $updated = $ini.Substring(0, $section.Index) + $preferences + $ini.Substring($section.Index + $section.Length)
    if ($updated -ne $ini) { [IO.File]::WriteAllText($iniPath, $updated, [Text.UTF8Encoding]::new($false)) }
}

$startupLock = [Threading.Mutex]::new($false, 'Local\JemberMartLaragonStartup')
$ownsLock = $false
try {
    $ownsLock = $startupLock.WaitOne(0)
    if (-not $ownsLock) { exit 0 }
    New-Item -ItemType Directory -Path (Split-Path $logPath -Parent) -Force | Out-Null
    if (-not (Test-Path -LiteralPath $laragonExe -PathType Leaf)) { throw 'Laragon tidak ditemukan.' }
    if (-not (Get-Process -Name laragon -ErrorAction SilentlyContinue)) {
        Enable-LaragonAutoStart
        Start-Process -FilePath $laragonExe -WorkingDirectory $laragonRoot -WindowStyle Minimized | Out-Null
        Write-StartupLog 'Laragon dijalankan; Apache dan MySQL dimulai oleh opsi AutoStart Laragon.'
    }
    # Check the actual project, rather than treating another program on port 8080 as success.
    $ready = $false
    $lastError = ''
    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        try {
            $page = Invoke-WebRequest -Uri ($siteUrl + 'admin/login') -UseBasicParsing -TimeoutSec 2
            $homePage = Invoke-WebRequest -Uri $siteUrl -UseBasicParsing -TimeoutSec 2
            if ($page.StatusCode -eq 200 -and $page.Content -match '<title>Masuk Admin \| Jember Mart</title>' -and $homePage.StatusCode -eq 200 -and $homePage.Content -match 'Jember Mart') {
                $ready = $true
                break
            }
        } catch { $lastError = $_.Exception.Message }
        Start-Sleep -Seconds 1
    }
    if (-not $ready) { throw ('Jember Mart belum merespons di port 8080. Periksa Apache dan MySQL melalui Laragon; tidak ada aplikasi lain yang dihentikan. ' + $lastError) }
    Write-StartupLog ('Siap: ' + $siteUrl)
    if ($OpenBrowser) { Start-Process $siteUrl | Out-Null }
    Write-Output ('Website siap: ' + $siteUrl)
} catch {
    Write-StartupLog ('Gagal: ' + $_.Exception.Message)
    Write-Error $_.Exception.Message
    exit 1
} finally {
    if ($ownsLock) { $startupLock.ReleaseMutex() }
    $startupLock.Dispose()
}
