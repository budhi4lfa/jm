param(
    [ValidateRange(1024, 65535)]
    [int] $Port = 8080,
    [string] $PhpPath,
    [string] $MysqlPath,
    [switch] $BootstrapAdmin
)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path

if (-not $PhpPath) {
    $phpCommand = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
    $PhpPath = if ($phpCommand) { $phpCommand.Source } else { 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe' }
}
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw 'PHP belum ditemukan. Jalankan dari terminal Laragon atau isi -PhpPath.'
}
& $PhpPath -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'Pilih PHP 8.2 atau lebih baru di Laragon atau isi -PhpPath.' }

function Invoke-Spark {
    & $PhpPath spark @args
    if ($LASTEXITCODE -ne 0) { throw "Perintah Spark gagal dengan kode $LASTEXITCODE." }
}

Push-Location -LiteralPath $projectPath
try {
    if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) {
        if (-not $MysqlPath) {
            $mysqlCommand = Get-Command mysql -CommandType Application -ErrorAction SilentlyContinue
            $MysqlPath = if ($mysqlCommand) {
                $mysqlCommand.Source
            } else {
                Get-ChildItem -LiteralPath 'C:\laragon\bin\mysql' -Directory -ErrorAction SilentlyContinue |
                    ForEach-Object { Join-Path $_.FullName 'bin\mysql.exe' } |
                    Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } |
                    Select-Object -First 1
            }
        }
        if (-not $MysqlPath -or -not (Test-Path -LiteralPath $MysqlPath -PathType Leaf)) {
            throw 'Klien MySQL belum ditemukan. Jalankan dari terminal Laragon atau isi -MysqlPath.'
        }
        & $MysqlPath --no-defaults --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --execute='CREATE DATABASE IF NOT EXISTS jembermart CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;'
        if ($LASTEXITCODE -ne 0) {
            throw 'Aktifkan MySQL Laragon. Jika akun database memakai kata sandi atau port lain, buat database dan isi .env sesuai panduan Fase 2.'
        }
        Copy-Item -LiteralPath 'env' -Destination '.env'
    }

    Invoke-Spark migrate
    Invoke-Spark db:seed ContentSeeder

    if ($BootstrapAdmin) {
        $adminEmail = Read-Host 'Email Super Admin awal'
        $adminPassword = Read-Host 'Kata sandi (minimal 12 karakter)' -AsSecureString
        $secretPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminPassword)
        $oldEmail = [Environment]::GetEnvironmentVariable('jembermart.admin.email', 'Process')
        $oldPassword = [Environment]::GetEnvironmentVariable('jembermart.admin.password', 'Process')
        try {
            [Environment]::SetEnvironmentVariable('jembermart.admin.email', $adminEmail, 'Process')
            [Environment]::SetEnvironmentVariable('jembermart.admin.password', [Runtime.InteropServices.Marshal]::PtrToStringBSTR($secretPointer), 'Process')
            Invoke-Spark db:seed BootstrapAdminSeeder
        } finally {
            [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secretPointer)
            $adminPassword.Dispose()
            [Environment]::SetEnvironmentVariable('jembermart.admin.email', $oldEmail, 'Process')
            [Environment]::SetEnvironmentVariable('jembermart.admin.password', $oldPassword, 'Process')
        }
    }

    $previousUrl = [Environment]::GetEnvironmentVariable('app.baseURL', 'Process')
    try {
        [Environment]::SetEnvironmentVariable('app.baseURL', "http://127.0.0.1:$Port/", 'Process')
        Write-Host "Website: http://127.0.0.1:$Port/"
        Write-Host "Login admin: http://127.0.0.1:$Port/admin/login"
        & $PhpPath -d variables_order=EGPCS -d upload_max_filesize=5M -d post_max_size=48M -d max_file_uploads=24 -d max_input_vars=2000 -d display_errors=0 -d display_startup_errors=0 -d expose_php=0 -S "127.0.0.1:$Port" -t public scripts/local-router.php
        if ($LASTEXITCODE -ne 0) { throw 'Server lokal gagal dijalankan. Pastikan port belum digunakan.' }
    } finally {
        [Environment]::SetEnvironmentVariable('app.baseURL', $previousUrl, 'Process')
    }
} finally {
    Pop-Location
}
