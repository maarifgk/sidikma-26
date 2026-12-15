param(
    [switch]$ResetPreview
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$previewRoot = Join-Path $projectRoot 'storage\preview-6b'
$databaseRoot = Join-Path $previewRoot 'database'
$databasePath = Join-Path $databaseRoot 'sidikma-preview.sqlite'
$storagePath = Join-Path $previewRoot 'laravel-storage'

Set-Location $projectRoot
New-Item -ItemType Directory -Force -Path $databaseRoot, $storagePath | Out-Null
New-Item -ItemType Directory -Force -Path `
    (Join-Path $storagePath 'framework\views'), `
    (Join-Path $storagePath 'framework\cache\data'), `
    (Join-Path $storagePath 'framework\sessions'), `
    (Join-Path $storagePath 'logs'), `
    (Join-Path $storagePath 'app\private'), `
    (Join-Path $storagePath 'app\public') | Out-Null

if ($ResetPreview -and (Test-Path -LiteralPath $databasePath)) {
    Remove-Item -LiteralPath $databasePath -Force
}

$env:APP_ENV = 'preview'
$env:APP_DEBUG = 'true'
$env:APP_URL = 'http://127.0.0.1:8000'
$env:APP_KEY = 'base64:U2lkaWttYVByZXZpZXdLZXlGb3JMb2NhbDY=' 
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
$env:SIDIKMA_PREVIEW_DB_PATH = $databasePath

function Invoke-Artisan([string[]]$Arguments) {
    & php artisan @Arguments --env=preview
    if ($LASTEXITCODE -ne 0) {
        throw "Artisan gagal: php artisan $($Arguments -join ' ')"
    }
}

# Config cache lama dapat memuat koneksi aktif. Hapus cache konfigurasi sebelum
# setiap pemeriksaan/migrasi; tidak ada command yang menyentuh database aktif.
Invoke-Artisan @('config:clear')

if (-not (Test-Path -LiteralPath $databasePath)) {
    New-Item -ItemType File -Path $databasePath | Out-Null
    Invoke-Artisan @('migrate', '--database=sqlite', '--force')
    Invoke-Artisan @('db:seed', '--class=Database\Seeders\PreviewSeeder', '--force')
}

$status = & php artisan migrate:status --database=sqlite --env=preview 2>&1
if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath $databasePath)) {
    throw 'Startup dibatalkan: koneksi database preview tidak dapat diverifikasi.'
}
$verification = & php -r "`$path = getenv('SIDIKMA_PREVIEW_DB_PATH'); `$pdo = new PDO('sqlite:' . `$path); `$tables = `$pdo->query('select count(*) from sqlite_master where type = char(116)||char(97)||char(98)||char(108)||char(101)')->fetchColumn(); `$schools = `$pdo->query('select count(*) from schools')->fetchColumn(); `$invoices = `$pdo->query('select count(*) from payment_invoices')->fetchColumn(); if ((int) `$schools < 1 || (int) `$invoices < 1) { exit(1); } echo json_encode(['database' => realpath(`$path), 'tables' => (int) `$tables, 'schools' => (int) `$schools, 'invoices' => (int) `$invoices]);"
if ($LASTEXITCODE -ne 0 -or $verification -notmatch 'invoices') {
    throw 'Startup dibatalkan: isi database preview tidak dapat diverifikasi.'
}

Write-Host 'SIDIKMA preview database terverifikasi:' -ForegroundColor Green
Write-Host $verification
Write-Host 'Login admin: http://127.0.0.1:8000/app/login'
Write-Host 'Daftar tagihan sekolah: http://127.0.0.1:8000/app/school-invoices'
Write-Host 'Akun: preview.admin@example.test / PreviewAdmin!2026'
Write-Host 'Payment gateway: local mock; tidak ada transaksi Midtrans nyata.'
Write-Host 'Server berjalan di http://127.0.0.1:8000 (Ctrl+C untuk berhenti).'

& php artisan serve --host=127.0.0.1 --port=8000 --env=preview
