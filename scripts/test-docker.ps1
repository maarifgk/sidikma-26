[CmdletBinding()]
param(
    [string]$PreviewHost = '127.0.0.1',
    [int]$PreviewPort = 8003,
    [int]$DockerTimeoutSeconds = 120,
    [switch]$SkipBrowser
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$RuntimeRoot = Join-Path $ProjectRoot 'storage/testing/REC-19A-docker-runtime'
$ComposeFile = Join-Path $RuntimeRoot 'compose.yaml'
$Dockerfile = Join-Path $RuntimeRoot 'Dockerfile'
$ComposeProject = 'sidikma-testing'
$Context = 'desktop-linux'
$AppUrl = "http://$PreviewHost`:$PreviewPort"

function Write-Step([string]$Message) { Write-Host "[SIDIKMA Docker] $Message" -ForegroundColor Cyan }
function Fail([string]$Message) { throw "[SIDIKMA Docker] $Message" }
function Test-DockerEngine {
    $previousErrorAction = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    & docker --context $Context info 1>$null 2>$null
    $ready = ($LASTEXITCODE -eq 0)
    $ErrorActionPreference = $previousErrorAction
    return $ready
}
function Invoke-Docker([string[]]$Arguments) {
    & docker @('--context', $Context) @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Docker command failed: docker --context $Context $($Arguments -join ' ')" }
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { Fail 'Docker CLI tidak ditemukan.' }

Write-Step 'Memeriksa Docker Engine.'
if (-not (Test-DockerEngine)) {
    Write-Step 'Docker Engine belum aktif; menjalankan docker desktop start.'
    & docker desktop start
    if ($LASTEXITCODE -ne 0) { Fail 'Docker Desktop gagal dijalankan otomatis.' }
}

$deadline = (Get-Date).AddSeconds($DockerTimeoutSeconds)
do {
    if (Test-DockerEngine) { break }
    Start-Sleep -Seconds 2
} while ((Get-Date) -lt $deadline)
if (-not (Test-DockerEngine)) { Fail "Docker Engine tidak siap setelah $DockerTimeoutSeconds detik. Periksa Docker Desktop dan context $Context." }

Write-Step 'Memverifikasi context desktop-linux tanpa mengubah context global.'
$contextExists = (& docker context ls --format '{{.Name}}' | Where-Object { $_ -eq $Context })
if (-not $contextExists) { Fail "Context Docker '$Context' tidak tersedia." }

New-Item -ItemType Directory -Force -Path $RuntimeRoot | Out-Null

@'
FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libicu-dev libzip-dev libpng-dev libonig-dev libxml2-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install bcmath exif gd intl mbstring mysqli opcache pcntl pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
CMD ["sh", "-lc", "composer install --no-interaction --prefer-dist && php artisan migrate --seed --force && php artisan serve --host=0.0.0.0 --port=8000"]
'@ | Set-Content -LiteralPath $Dockerfile -Encoding utf8

@"
name: $ComposeProject
services:
  db:
    image: mariadb:11.4
    environment:
      MARIADB_DATABASE: sidikma_testing
      MARIADB_USER: sidikma_testing
      MARIADB_PASSWORD: sidikma_testing_password
      MARIADB_ROOT_PASSWORD: sidikma_testing_root_password
    volumes:
      - sidikma_testing_mysql_data:/var/lib/mysql
    healthcheck:
      test: ["CMD-SHELL", "mariadb-admin ping -h 127.0.0.1 -u root -psidikma_testing_root_password --silent"]
      interval: 3s
      timeout: 3s
      retries: 30
  app:
    build:
      context: $ProjectRoot.Replace('\','/')
      dockerfile: $Dockerfile.Replace('\','/')
    environment:
      APP_ENV: testing
      APP_KEY: base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=
      APP_URL: $AppUrl
      ASSET_URL: $AppUrl
      DB_CONNECTION: mysql
      DB_HOST: db
      DB_PORT: 3306
      DB_DATABASE: sidikma_testing
      DB_USERNAME: sidikma_testing
      DB_PASSWORD: sidikma_testing_password
      SIDIKMA_DB_CONNECTION: mysql
      SIDIKMA_DB_HOST: db
      SIDIKMA_DB_PORT: 3306
      SIDIKMA_DB_DATABASE: sidikma_testing
      SIDIKMA_DB_USERNAME: sidikma_testing
      SIDIKMA_DB_PASSWORD: sidikma_testing_password
      CACHE_STORE: array
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync
      MAIL_MAILER: array
      TURNSTILE_ENABLED: 'false'
    volumes:
      - '$ProjectRoot.Replace('\','/'):/var/www/html'
    ports:
      - '${PreviewPort}:8000'
    depends_on:
      db:
        condition: service_healthy
  browser:
    image: mcr.microsoft.com/playwright:v1.55.0-noble
    working_dir: /work
    volumes:
      - '$ProjectRoot.Replace('\','/'):/work'
    depends_on:
      - app
    entrypoint: ["node", "-e"]
    command: ["const {{ chromium }} = require('playwright'); (async()=>{{ const b=await chromium.launch({{headless:true}}); const p=await b.newPage(); const r=await p.goto('http://app:8000/app/login'); if(!r || !r.ok()) throw new Error('Login page unavailable'); console.log('Browser smoke PASS', r.status()); await b.close(); }})().catch(e=>{{ console.error(e); process.exit(1); }});"]
volumes:
  sidikma_testing_mysql_data:
    name: sidikma_testing_mysql_data
"@ | Set-Content -LiteralPath $ComposeFile -Encoding utf8

Write-Step 'Membangun dan menyalakan container aplikasi serta database testing.'
Invoke-Docker @('compose','-f',$ComposeFile,'-p',$ComposeProject,'up','-d','--build','db','app')

Write-Step 'Menunggu aplikasi merespons.'
$deadline = (Get-Date).AddSeconds($DockerTimeoutSeconds)
do {
    try { $response = Invoke-WebRequest -Uri "$AppUrl/app/login" -UseBasicParsing -TimeoutSec 5; if ($response.StatusCode -ge 200 -and $response.StatusCode -lt 500) { break } } catch { }
    Start-Sleep -Seconds 2
} while ((Get-Date) -lt $deadline)
if (-not $response) { Fail "Aplikasi tidak siap pada $AppUrl setelah $DockerTimeoutSeconds detik." }

Write-Step 'Menjalankan Laravel dan PHPUnit dari container aplikasi.'
Invoke-Docker @('compose','-f',$ComposeFile,'-p',$ComposeProject,'exec','-T','app','php','artisan','about')
Invoke-Docker @('compose','-f',$ComposeFile,'-p',$ComposeProject,'exec','-T','app','php','artisan','test','tests/Feature/DashboardScopeTest.php','tests/Feature/MidtransCheckoutTest.php','tests/Feature/SidikmaAuthenticationTest.php','tests/Unit/TurnstileVerifierTest.php')

if (-not $SkipBrowser) {
    Write-Step 'Menjalankan browser smoke test dari container Playwright.'
    Invoke-Docker @('compose','-f',$ComposeFile,'-p',$ComposeProject,'run','--rm','browser')
}

Write-Step "Testing Docker selesai. Container dan volume dipertahankan; tidak ada docker compose down -v dijalankan. Preview: $AppUrl"
