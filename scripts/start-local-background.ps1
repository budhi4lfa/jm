param(
    [ValidateRange(1024, 65535)]
    [int] $Port = 8080,
    [string] $PhpPath = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe'
)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path

function Test-ProjectPort {
    $probe = [System.Net.Sockets.TcpClient]::new()
    try {
        $connection = $probe.ConnectAsync('127.0.0.1', $Port)
        return $connection.Wait(800) -and $probe.Connected
    } catch {
        return $false
    } finally {
        $probe.Dispose()
    }
}

try {
    if (-not (Test-Path -LiteralPath (Join-Path $projectPath '.env') -PathType Leaf)) {
        throw 'Konfigurasi belum tersedia. Jalankan scripts/start-local.ps1 untuk instalasi pertama.'
    }
    if (-not (Test-ProjectPort)) {
        if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
            throw 'PHP Laragon tidak ditemukan. Isi parameter -PhpPath dengan lokasi PHP 8.2 atau lebih baru.'
        }
        & $PhpPath -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);'
        if ($LASTEXITCODE -ne 0) { throw 'Gunakan PHP 8.2 atau lebih baru.' }

        $logPath = Join-Path $projectPath 'build'
        New-Item -ItemType Directory -Path $logPath -Force | Out-Null
        $previousUrl = [Environment]::GetEnvironmentVariable('app.baseURL', 'Process')
        try {
            [Environment]::SetEnvironmentVariable('app.baseURL', "http://localhost:$Port/", 'Process')
            $server = Start-Process -FilePath $PhpPath -ArgumentList @(
                '-d', 'variables_order=EGPCS', '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=48M',
                '-d', 'max_file_uploads=24', '-d', 'max_input_vars=2000', '-d', 'display_errors=0',
                '-d', 'display_startup_errors=0', '-d', 'expose_php=0',
                '-S', "127.0.0.1:$Port", '-t', 'public', 'scripts/local-router.php'
            ) -WorkingDirectory $projectPath -WindowStyle Hidden -PassThru `
                -RedirectStandardOutput (Join-Path $logPath 'local-server-output.log') `
                -RedirectStandardError (Join-Path $logPath 'local-server-error.log')
        } finally {
            [Environment]::SetEnvironmentVariable('app.baseURL', $previousUrl, 'Process')
        }
        for ($attempt = 0; $attempt -lt 20; $attempt++) {
            if (Test-ProjectPort) { break }
            if ($server.HasExited) { throw 'Server berhenti saat dijalankan. Periksa build/local-server-error.log.' }
            Start-Sleep -Milliseconds 150
        }
        if (-not (Test-ProjectPort)) { throw 'Server belum merespons. Periksa build/local-server-error.log.' }
        Write-Host 'Server Jember Mart berhasil dinyalakan di latar belakang.'
    } else {
        Write-Host "Port $Port sudah aktif. Memeriksa Jember Mart..."
    }

    $login = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/admin/login" -UseBasicParsing -TimeoutSec 15
    if ($login.StatusCode -ne 200 -or $login.Content -notmatch '<title>Masuk Admin \| Jember Mart</title>') {
        throw "Port $Port belum menampilkan login Jember Mart. Jangan hentikan program lain tanpa memeriksanya."
    }
    $homePage = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/" -UseBasicParsing -TimeoutSec 15
    if ($homePage.StatusCode -ne 200) { throw 'Beranda belum dapat dibuka.' }
    Write-Host "Website: http://localhost:$Port/"
    Write-Host "Login admin: http://localhost:$Port/admin/login"
    Write-Host 'Beranda dan halaman login berhasil diperiksa. Jendela ini boleh ditutup.'
    Write-Host 'Setelah komputer dinyalakan ulang, jalankan peluncur ini lagi. Pastikan MySQL di Laragon aktif.'
} catch {
    Write-Host ('Belum berhasil: ' + $_.Exception.Message)
    Write-Host 'Pastikan MySQL Laragon aktif. Detail server ada di build/local-server-error.log.'
    exit 1
}
