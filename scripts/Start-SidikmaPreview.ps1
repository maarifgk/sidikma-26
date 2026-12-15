[CmdletBinding()]
param(
    [switch]$ResetPreview
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$previewRoot = Join-Path $projectRoot 'storage\preview-6b'
$databaseRoot = Join-Path $previewRoot 'database'
$databasePath = Join-Path $databaseRoot 'sidikma-preview.sqlite'
$storagePath = Join-Path $previewRoot 'laravel-storage'
$previewKeyPath = Join-Path $previewRoot '.preview-app-key'

Set-Location $projectRoot

if ($ResetPreview) {
    throw 'ResetPreview dinonaktifkan untuk mencegah penghapusan database preview. Hapus database preview secara manual hanya setelah pemeriksaan dan persetujuan terpisah.'
}

New-Item -ItemType Directory -Force -Path $databaseRoot, $storagePath | Out-Null
New-Item -ItemType Directory -Force -Path `
    (Join-Path $storagePath 'framework\views'), `
    (Join-Path $storagePath 'framework\cache\data'), `
    (Join-Path $storagePath 'framework\sessions'), `
    (Join-Path $storagePath 'logs'), `
    (Join-Path $storagePath 'fonts'), `
    (Join-Path $storagePath 'app\private'), `
    (Join-Path $storagePath 'app\public') | Out-Null

if (Test-Path -LiteralPath $previewKeyPath) {
    $previewKey = (Get-Content -LiteralPath $previewKeyPath -Raw).Trim()
} else {
    $previewKey = (& php -r "echo 'base64:' . base64_encode(random_bytes(32));").Trim()
    if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($previewKey)) {
        throw 'Startup dibatalkan: APP_KEY preview tidak dapat dibuat.'
    }

    Set-Content -LiteralPath $previewKeyPath -Value $previewKey -NoNewline -Encoding ascii
}

if ($previewKey -notmatch '^base64:[A-Za-z0-9+/]+=*$') {
    throw 'Startup dibatalkan: format APP_KEY preview tidak valid.'
}

try {
    $decodedKey = [Convert]::FromBase64String($previewKey.Substring(7))
} catch {
    throw 'Startup dibatalkan: APP_KEY preview bukan Base64 yang valid.'
}

if ($decodedKey.Length -ne 32) {
    throw "Startup dibatalkan: APP_KEY preview harus 32 byte untuk AES-256-CBC, bukan $($decodedKey.Length) byte."
}

$env:APP_ENV = 'preview'
$env:APP_DEBUG = 'true'
$env:APP_URL = 'http://127.0.0.1:8000'
$env:APP_KEY = $previewKey
$env:LARAVEL_STORAGE_PATH = $storagePath
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $databasePath
$env:DB_URL = ''
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '0'
$env:DB_USERNAME = 'preview-disabled'
$env:DB_PASSWORD = 'preview-disabled'
$env:SIDIKMA_DB_CONNECTION = 'sqlite'
$env:SIDIKMA_DB_DATABASE = $databasePath
$env:SIDIKMA_DB_URL = ''
$env:SIDIKMA_DB_USERNAME = 'preview-disabled'
$env:SIDIKMA_DB_PASSWORD = 'preview-disabled'
$env:SIDIKMA_OLD_DB_CONNECTION = 'sqlite'
$env:SIDIKMA_OLD_DB_DATABASE = $databasePath
$env:SIDIKMA_OLD_DB_URL = ''
$env:SIDIKMA_OLD_DB_USERNAME = 'preview-disabled'
$env:SIDIKMA_OLD_DB_PASSWORD = 'preview-disabled'
$env:CACHE_STORE = 'file'
$env:CACHE_PREFIX = 'sidikma-preview-6b'
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'sidikma_preview_6b_session'
$env:SESSION_PATH = '/'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'log'
$env:MAIL_LOG_CHANNEL = 'single'
$env:FILESYSTEM_DISK = 'local'
$env:MIDTRANS_SERVER_KEY = ''
$env:MIDTRANS_CLIENT_KEY = ''
$env:MIDTRANS_IS_PRODUCTION = 'false'
$env:SIDIKMA_PREVIEW_EXTERNAL_API_DISABLED = 'true'
$env:SIDIKMA_PREVIEW_DB_PATH = $databasePath

function Invoke-Artisan([string[]]$Arguments) {
    & php artisan @Arguments --env=preview --no-ansi
    if ($LASTEXITCODE -ne 0) {
        throw "Artisan gagal: php artisan $($Arguments -join ' ')"
    }
}

# Hapus config cache lama sebelum validasi efektif. Ini tidak menyentuh database.
Invoke-Artisan @('config:clear')
Invoke-Artisan @('route:clear')
Invoke-Artisan @('view:clear')

& php artisan preview:verify --env=preview --no-ansi
if ($LASTEXITCODE -ne 0) {
    throw 'Startup dibatalkan: konfigurasi efektif tidak terisolasi.'
}

if (-not (Test-Path -LiteralPath $databasePath)) {
    New-Item -ItemType File -Path $databasePath | Out-Null
}

# Migration dan seeder hanya diarahkan ke file SQLite preview yang telah diverifikasi.
Invoke-Artisan @('migrate', '--database=sqlite', '--force')
Invoke-Artisan @('db:seed', '--class=Database\Seeders\PreviewSeeder', '--force')

& php artisan preview:verify --fixtures --env=preview --no-ansi
if ($LASTEXITCODE -ne 0) {
    throw 'Startup dibatalkan: isi database preview tidak dapat diverifikasi.'
}

Write-Host 'SIDIKMA preview 6B terverifikasi: konfigurasi SQLite, fixture, dan storage terisolasi.' -ForegroundColor Green
Write-Host 'Login admin: http://127.0.0.1:8000/app/login'
Write-Host 'Daftar tagihan sekolah: http://127.0.0.1:8000/app/school-invoices'
Write-Host 'Detail tagihan: buka tombol Lihat dari daftar tagihan sekolah.'
Write-Host 'Akun preview: preview.admin@example.test / PreviewAdmin!2026'
Write-Host 'Payment gateway: local mock; tidak ada transaksi Midtrans nyata.'
Write-Host 'Server berjalan di http://127.0.0.1:8000 (Ctrl+C untuk berhenti).'

& php artisan serve --host=127.0.0.1 --port=8000 --env=preview
