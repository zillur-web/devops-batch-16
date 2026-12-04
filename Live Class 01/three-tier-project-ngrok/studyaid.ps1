# ============================================================================
#  KIVABE CHALABEN
# ============================================================================
#
#  1) LOCAL (shudhu Docker, ngrok chara)  ->  http://localhost:8200
#
#     powershell -ExecutionPolicy Bypass -File c:\xampp\htdocs\studyaid\studyaid.ps1 start
#
#  2) LIVE (Docker + ngrok, public URL)   ->  https://<your-domain>.ngrok-free.app
#
#     powershell -ExecutionPolicy Bypass -File c:\xampp\htdocs\studyaid\studyaid.ps1 live
#
#  Bondho korte:
#
#     powershell -ExecutionPolicy Bypass -File c:\xampp\htdocs\studyaid\studyaid.ps1 stop
#
#  ----------------------------------------------------------------------------
#  Duto command-i nijei kore: Docker Desktop chalu, config file + APP_KEY +
#  DB password banano (prothombar), build, start, prothombar DB seed.
#  `live` prothombar ngrok authtoken ar domain jiggesh korbe
#  (https://dashboard.ngrok.com).
#
#  `start` <-> `live` jekono shomoy switch kora jay; script APP_URL ar
#  secure cookie setting mode onujayi bodle dey.
#
#  Onnano command dekhte:  .\studyaid.ps1 help
#
#  Note: docker-compose.yml, backend/Dockerfile, frontend/Dockerfile,
#  docker/nginx/default.conf age banate hobe (NGROK-IMPLEMENTATION.md).
# ============================================================================

param(
    [Parameter(Position = 0)]
    [ValidateSet('help', 'start', 'live', 'stop', 'down', 'restart', 'status', 'logs', 'rebuild',
                 'migrate', 'seed', 'shell', 'tinker', 'artisan', 'backup', 'import',
                 'import-storage', 'domain', 'setup', 'reset')]
    [string]$Command = 'help',

    [Parameter(Position = 1, ValueFromRemainingArguments = $true)]
    [string[]]$Args2
)

$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
$RootEnv = Join-Path $Root '.env'
$BackendEnv = Join-Path $Root 'backend\.env.docker'
$BackendEnvExample = Join-Path $Root 'backend\.env.example'
$Entrypoint = Join-Path $Root 'backend\docker\entrypoint.sh'
$SeedMarker = Join-Path $Root '.docker-seeded'

Set-Location $Root

# ---------------------------------------------------------------- helpers

function Write-Step($msg) { Write-Host "==> $msg" -ForegroundColor Cyan }
function Write-Ok($msg)   { Write-Host "    $msg" -ForegroundColor Green }
function Write-Warn($msg) { Write-Host "    $msg" -ForegroundColor Yellow }
function Fail($msg)       { Write-Host "ERROR: $msg" -ForegroundColor Red; exit 1 }

function Write-FileNoBom([string]$Path, [string]$Content) {
    [System.IO.File]::WriteAllText($Path, $Content, (New-Object System.Text.UTF8Encoding($false)))
}

function Get-EnvValue([string]$Path, [string]$Key) {
    if (-not (Test-Path $Path)) { return $null }
    foreach ($line in [System.IO.File]::ReadAllLines($Path)) {
        if ($line -match "^\s*$([regex]::Escape($Key))\s*=(.*)$") {
            return $Matches[1].Trim().Trim('"')
        }
    }
    return $null
}

function Set-EnvValue([string]$Path, [string]$Key, [string]$Value) {
    $content = ''
    if (Test-Path $Path) { $content = [System.IO.File]::ReadAllText($Path) }
    $pattern = "(?m)^\s*#?\s*$([regex]::Escape($Key))\s*=.*$"
    if ($content -match $pattern) {
        $content = [regex]::Replace($content, $pattern, "$Key=$Value")
    } else {
        if ($content.Length -gt 0 -and -not $content.EndsWith("`n")) { $content += "`n" }
        $content += "$Key=$Value`n"
    }
    Write-FileNoBom $Path $content
}

function New-RandomString([int]$Length = 24) {
    $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'.ToCharArray()
    $bytes = New-Object byte[] $Length
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

function New-AppKey {
    $bytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    'base64:' + [Convert]::ToBase64String($bytes)
}

function Read-Value([string]$Prompt, [string]$Default) {
    $suffix = ''
    if ($Default) { $suffix = " [$Default]" }
    $v = Read-Host "$Prompt$suffix"
    if ([string]::IsNullOrWhiteSpace($v)) { return $Default }
    return $v.Trim()
}

function Test-DockerEngine {
    $prev = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        & docker info *> $null
        return ($LASTEXITCODE -eq 0)
    } catch {
        return $false
    } finally {
        $ErrorActionPreference = $prev
    }
}

function Assert-Docker {
    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        Fail 'Docker installed nei. Docker Desktop install korun: https://www.docker.com/products/docker-desktop'
    }
    if (Test-DockerEngine) { return }

    $exe = Join-Path $env:ProgramFiles 'Docker\Docker\Docker Desktop.exe'
    if (-not (Test-Path $exe)) {
        Fail 'Docker Desktop chalu nei. Open kore "Engine running" howa porjonto wait korun.'
    }
    Write-Step 'Docker Desktop chalu korchi (1-2 minute lagte pare)...'
    Start-Process $exe | Out-Null
    $deadline = (Get-Date).AddSeconds(180)
    while ((Get-Date) -lt $deadline) {
        Start-Sleep -Seconds 5
        Write-Host '.' -NoNewline
        if (Test-DockerEngine) { Write-Host ''; Write-Ok 'Docker ready.'; return }
    }
    Write-Host ''
    Fail 'Docker Desktop 3 minute-eo ready hoyni. Manually open kore "Engine running" dekhe abar chalan.'
}

function Assert-DockerFiles {
    foreach ($f in 'docker-compose.yml', 'backend\Dockerfile', 'frontend\Dockerfile', 'docker\nginx\default.conf') {
        if (-not (Test-Path (Join-Path $Root $f))) {
            Fail "$f nei. NGROK-IMPLEMENTATION.md onujayi file gulo age banan."
        }
    }
}

function Invoke-Compose {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) { Fail "docker compose $($args -join ' ') failed." }
}

function Get-ComposeIds([string[]]$ComposeArgs) {
    $prev = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try { return (& docker compose @ComposeArgs 2>$null) } finally { $ErrorActionPreference = $prev }
}

function Convert-ToLf([string]$Path) {
    if (-not (Test-Path $Path)) { return }
    $text = [System.IO.File]::ReadAllText($Path)
    if ($text.Contains("`r`n")) {
        Write-FileNoBom $Path ($text -replace "`r`n", "`n")
        Write-Ok "$(Split-Path $Path -Leaf): CRLF -> LF"
    }
}

function Get-Port {
    $p = Get-EnvValue $RootEnv 'NGINX_PORT'
    if (-not $p) { $p = '8200' }
    return $p
}

function Test-PortBusy([int]$Port) {
    $c = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
    return [bool]$c
}

function Wait-Healthy([int]$TimeoutSec = 240) {
    $url = "http://localhost:$(Get-Port)/up"
    Write-Step "App ready howar jonno wait ($url)..."
    $deadline = (Get-Date).AddSeconds($TimeoutSec)
    while ((Get-Date) -lt $deadline) {
        try {
            $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 5
            if ($r.StatusCode -eq 200) { Write-Host ''; Write-Ok 'App ready.'; return $true }
        } catch { }
        Start-Sleep -Seconds 3
        Write-Host '.' -NoNewline
    }
    Write-Host ''
    return $false
}

function Show-Urls([switch]$Live) {
    $port = Get-Port
    Write-Host ''
    Write-Host '  Frontend : ' -NoNewline; Write-Host "http://localhost:$port" -ForegroundColor Green
    Write-Host '  API      : ' -NoNewline; Write-Host "http://localhost:$port/api/v1" -ForegroundColor Green
    Write-Host '  Admin    : ' -NoNewline; Write-Host "http://localhost:$port/admin/login" -ForegroundColor Green
    if ($Live) {
        $domain = Get-EnvValue $RootEnv 'NGROK_DOMAIN'
        Write-Host '  PUBLIC   : ' -NoNewline; Write-Host "https://$domain" -ForegroundColor Magenta
        Write-Host '  Inspector: ' -NoNewline; Write-Host 'http://localhost:4040' -ForegroundColor Green
    }
    Write-Host ''
}

# ---------------------------------------------------------------- config

function Initialize-Config {
    if (-not (Test-Path $RootEnv)) {
        Write-Step 'Root .env banacchi'
        $content = @"
COMPOSE_PROJECT_NAME=studyaid

NGROK_AUTHTOKEN=
NGROK_DOMAIN=

MYSQL_DATABASE=studyaid
MYSQL_USER=studyaid
MYSQL_PASSWORD=$(New-RandomString 24)
MYSQL_ROOT_PASSWORD=$(New-RandomString 24)

NGINX_PORT=8200
"@
        Write-FileNoBom $RootEnv ($content -replace "`r`n", "`n")
        Write-Ok 'DB password auto-generated.'
    }

    if (-not (Test-Path $BackendEnv)) {
        Write-Step 'backend/.env.docker banacchi'
        if (-not (Test-Path $BackendEnvExample)) { Fail 'backend/.env.example nei.' }
        Copy-Item $BackendEnvExample $BackendEnv
    }

    $values = [ordered]@{
        APP_ENV                  = 'production'
        APP_DEBUG                = 'false'
        LOG_CHANNEL              = 'stderr'
        LOG_LEVEL                = 'info'
        DB_CONNECTION            = 'mysql'
        DB_HOST                  = 'mysql'
        DB_PORT                  = '3306'
        DB_DATABASE              = (Get-EnvValue $RootEnv 'MYSQL_DATABASE')
        DB_USERNAME              = (Get-EnvValue $RootEnv 'MYSQL_USER')
        DB_PASSWORD              = (Get-EnvValue $RootEnv 'MYSQL_PASSWORD')
        SANCTUM_STATEFUL_DOMAINS = ''
    }
    foreach ($k in $values.Keys) {
        if ((Get-EnvValue $BackendEnv $k) -ne $values[$k]) { Set-EnvValue $BackendEnv $k $values[$k] }
    }

    if (-not (Get-EnvValue $BackendEnv 'APP_KEY')) {
        Set-EnvValue $BackendEnv 'APP_KEY' (New-AppKey)
        Write-Ok 'APP_KEY generate kora hoyeche.'
    }
    if ((Get-EnvValue $BackendEnv 'MAIL_FROM_NAME') -like '*${APP_NAME}*') {
        Set-EnvValue $BackendEnv 'MAIL_FROM_NAME' '"StudyAid"'
    }
    if ((Get-EnvValue $BackendEnv 'PAYMENT_MANUAL_WEBHOOK_SECRET') -eq 'studyaid-manual-secret') {
        Set-EnvValue $BackendEnv 'PAYMENT_MANUAL_WEBHOOK_SECRET' (New-RandomString 32)
    }

    Update-GitIgnore
    Convert-ToLf $Entrypoint
}

function Update-GitIgnore {
    $gi = Join-Path $Root '.gitignore'
    $giText = ''
    if (Test-Path $gi) { $giText = [System.IO.File]::ReadAllText($gi) }
    $add = @()
    foreach ($line in '.env', 'backend/.env.docker', 'backups/', '.docker-seeded') {
        if ($giText -notmatch "(?m)^$([regex]::Escape($line))\s*$") { $add += $line }
    }
    if ($add.Count -gt 0) {
        if ($giText.Length -gt 0 -and -not $giText.EndsWith("`n")) { $giText += "`n" }
        Write-FileNoBom $gi ($giText + ($add -join "`n") + "`n")
    }
}

function ConvertTo-NgrokDomain([string]$Value) {
    if (-not $Value) { return $null }
    $d = ($Value.Trim() -replace '^https?://', '' -replace '/.*$', '').ToLower()
    if ($d -notmatch '^[a-z0-9-]+(\.[a-z0-9-]+)+$') { return $null }
    return $d
}

function Initialize-Ngrok([switch]$Force) {
    $token = Get-EnvValue $RootEnv 'NGROK_AUTHTOKEN'
    $domain = ConvertTo-NgrokDomain (Get-EnvValue $RootEnv 'NGROK_DOMAIN')
    if ($token -and $domain -and -not $Force) { return }

    Write-Step 'ngrok info lagbe (https://dashboard.ngrok.com)'
    if (-not $token -or $Force) {
        $hint = ''
        if ($token) { $hint = ' (Enter = ager ta rakhun ...' + $token.Substring($token.Length - 4) + ')' }
        $new = Read-Host "ngrok authtoken$hint"
        if (-not [string]::IsNullOrWhiteSpace($new)) { $token = $new.Trim() }
        if (-not $token) { Fail 'Authtoken lagbe.' }
        if ($token.Length -lt 30) { Fail 'Authtoken choto/bhul mone hocche. Dashboard -> Your Authtoken theke full copy korun.' }
    }
    if (-not $domain -or $Force) {
        Write-Warn 'Free plan-e nijer naam deya jay na. Dashboard -> Domains page-e je domain ache'
        Write-Warn '(jemon abc-xyz-123.ngrok-free.app / .ngrok-free.dev) seta hubohu copy korun.'
        $domain = ConvertTo-NgrokDomain (Read-Value 'ngrok domain' $domain)
        if (-not $domain) { Fail 'Domain bhul. Full domain din, jemon abc-xyz-123.ngrok-free.app' }
    }

    Set-EnvValue $RootEnv 'NGROK_AUTHTOKEN' $token
    Set-EnvValue $RootEnv 'NGROK_DOMAIN' $domain
    Write-Ok "ngrok domain: $domain"
}

function Set-Mode([ValidateSet('local', 'live')][string]$Mode) {
    if ($Mode -eq 'live') {
        $url = 'https://' + (Get-EnvValue $RootEnv 'NGROK_DOMAIN')
        $secure = 'true'
    } else {
        $url = 'http://localhost:' + (Get-Port)
        $secure = 'false'
    }
    Set-EnvValue $BackendEnv 'APP_URL' $url
    Set-EnvValue $BackendEnv 'FRONTEND_URL' $url
    Set-EnvValue $BackendEnv 'SESSION_SECURE_COOKIE' $secure
    Write-Ok "Mode: $Mode ($url)"
}

# ---------------------------------------------------------------- start

function Start-App([switch]$Live) {
    Assert-Docker
    Assert-DockerFiles
    Initialize-Config
    if ($Live) { Initialize-Ngrok }

    $port = [int](Get-Port)
    $nginxUp = Get-ComposeIds @('ps', '-q', 'nginx')
    if (-not $nginxUp -and (Test-PortBusy $port)) {
        Fail "Port $port busy. XAMPP Apache / onno app bondho korun, ba .env-e NGINX_PORT bodlan."
    }

    if ($Live) { Set-Mode 'live' } else { Set-Mode 'local' }

    Write-Step 'Build + start (prothombar 5-10 minute lagte pare)'
    if ($Live) {
        Invoke-Compose --profile public up -d --build
    } else {
        Invoke-Compose up -d --build --remove-orphans
        $ng = Get-ComposeIds @('--profile', 'public', 'ps', '-q', 'ngrok')
        if ($ng) { Invoke-Compose --profile public stop ngrok }
    }

    if (-not (Wait-Healthy)) { Fail 'App ready hoyni. Log dekhun: .\studyaid.ps1 logs backend' }

    if (-not (Test-Path $SeedMarker)) {
        Write-Step 'Prothombar database seed'
        Invoke-Compose exec backend php artisan db:seed --force
        Write-FileNoBom $SeedMarker (Get-Date -Format o)
        Write-Ok 'Seed done.'
    }

    if ($Live) {
        Write-Step 'ngrok tunnel check'
        $tunnel = $null
        for ($i = 0; $i -lt 10 -and -not $tunnel; $i++) {
            Start-Sleep -Seconds 2
            try {
                $t = Invoke-RestMethod -Uri 'http://localhost:4040/api/tunnels' -TimeoutSec 3
                $tunnel = $t.tunnels | Where-Object { $_.public_url -like 'https://*' } | Select-Object -First 1
            } catch { }
        }
        if (-not $tunnel) {
            $prev = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
            $log = (docker compose --profile public logs --tail 30 ngrok 2>&1) -join "`n"
            $ErrorActionPreference = $prev
            Write-Host $log
            Show-Urls
            if ($log -match 'ERR_NGROK_314|custom hostname') {
                Fail 'ngrok domain bhul. Dashboard -> Domains theke asol domain copy kore chalan: .\studyaid.ps1 domain <domain>'
            }
            if ($log -match 'ERR_NGROK_4018|ERR_NGROK_105|authtoken') {
                Fail 'ngrok authtoken bhul. Thik korte: .\studyaid.ps1 setup'
            }
            Fail 'ngrok tunnel chalu hoyni. Upore-r log dekhun. App local-e chalu ache.'
        }
        Show-Urls -Live
    } else {
        Show-Urls
        Write-Ok 'Public korte: .\studyaid.ps1 live'
    }
}

# ---------------------------------------------------------------- other commands

function Cmd-Help {
    @'
StudyAid Docker + ngrok helper

  Main:
    .\studyaid.ps1 start              Local Docker (ngrok chara) -> http://localhost:8200
    .\studyaid.ps1 live               Docker + ngrok -> public https URL
    .\studyaid.ps1 stop               Sob bondho (data thakbe)

  Protidin:
    .\studyaid.ps1 status             Container status
    .\studyaid.ps1 logs [service]     Log (backend, frontend, nginx, queue, mysql, ngrok)
    .\studyaid.ps1 restart [service]  Restart
    .\studyaid.ps1 rebuild [service]  Code bodlanor por rebuild
    .\studyaid.ps1 down               Container remove (data thakbe)

  Laravel:
    .\studyaid.ps1 migrate            php artisan migrate --force
    .\studyaid.ps1 seed               php artisan db:seed --force
    .\studyaid.ps1 artisan <args>     Je kono artisan command
    .\studyaid.ps1 tinker             php artisan tinker
    .\studyaid.ps1 shell [service]    Container shell (default backend)

  Config / data:
    .\studyaid.ps1 setup              Config file banano/repair (+ ngrok info bodlano)
    .\studyaid.ps1 domain <name>      ngrok domain bodlano
    .\studyaid.ps1 backup             DB dump -> backups\
    .\studyaid.ps1 import <file.sql>  SQL file import
    .\studyaid.ps1 import-storage     backend\storage\app\public -> container
    .\studyaid.ps1 reset              Sob muche felbe (DB data soho!)
'@ | Write-Host
}

function Cmd-Setup {
    Initialize-Config
    $ans = Read-Value 'ngrok info set/bodlabo? (y/N)' 'N'
    if ($ans -match '^[yY]') { Initialize-Ngrok -Force }
    Write-Ok 'Setup shesh. Local: .\studyaid.ps1 start   Live: .\studyaid.ps1 live'
}

function Cmd-Domain {
    $new = ConvertTo-NgrokDomain ($Args2 | Select-Object -First 1)
    if (-not $new) { Fail 'Usage: .\studyaid.ps1 domain <abc-xyz-123.ngrok-free.app>' }
    Set-EnvValue $RootEnv 'NGROK_DOMAIN' $new
    Write-Ok "Domain: $new"
    $ng = Get-ComposeIds @('--profile', 'public', 'ps', '-q', 'ngrok')
    if ($ng) {
        Set-Mode 'live'
        Invoke-Compose --profile public up -d --force-recreate backend queue ngrok
    } else {
        Write-Ok 'Porer bar .\studyaid.ps1 live chalale notun domain use hobe.'
    }
}

function Get-DbCreds {
    @{
        User = Get-EnvValue $RootEnv 'MYSQL_USER'
        Pass = Get-EnvValue $RootEnv 'MYSQL_PASSWORD'
        Db   = Get-EnvValue $RootEnv 'MYSQL_DATABASE'
    }
}

function Cmd-Backup {
    $c = Get-DbCreds
    $dir = Join-Path $Root 'backups'
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $file = Join-Path $dir ("studyaid-{0}.sql" -f (Get-Date -Format 'yyyyMMdd-HHmmss'))
    Write-Step "Backup -> $file"
    $dump = docker compose exec -T -e "MYSQL_PWD=$($c.Pass)" mysql mysqldump -u $c.User --single-transaction --routines $c.Db
    if ($LASTEXITCODE -ne 0) { Fail 'Backup failed.' }
    Write-FileNoBom $file (($dump -join "`n") + "`n")
    Write-Ok "Done ($([math]::Round((Get-Item $file).Length / 1KB)) KB)"
}

function Cmd-Import {
    $file = $Args2 | Select-Object -First 1
    if (-not $file -or -not (Test-Path $file)) { Fail 'Usage: .\studyaid.ps1 import <file.sql>' }
    $ans = Read-Value "$file import korle existing table overwrite hote pare. Continue? (y/N)" 'N'
    if ($ans -notmatch '^[yY]') { return }
    $c = Get-DbCreds
    $abs = (Resolve-Path $file).Path
    Write-Step "Import $abs"
    Invoke-Compose cp $abs mysql:/tmp/import.sql
    Invoke-Compose exec -T -e "MYSQL_PWD=$($c.Pass)" mysql sh -c "mysql -u $($c.User) $($c.Db) < /tmp/import.sql && rm /tmp/import.sql"
    Write-FileNoBom $SeedMarker (Get-Date -Format o)
    Write-Ok 'Import done.'
}

function Cmd-ImportStorage {
    $src = Join-Path $Root 'backend\storage\app\public'
    if (-not (Test-Path $src)) { Fail "$src nei." }
    Write-Step 'Uploaded file container-e copy'
    Invoke-Compose cp "$src\." backend:/var/www/storage/app/public/
    Invoke-Compose exec backend chown -R www-data:www-data /var/www/storage
    Write-Ok 'Done.'
}

function Cmd-Reset {
    Write-Warn 'Eta sob container, DB data ar uploaded file MUCHE felbe.'
    $ans = Read-Host 'Confirm korte "RESET" likhun'
    if ($ans -ne 'RESET') { Write-Ok 'Cancelled.'; return }
    Invoke-Compose --profile public down -v
    if (Test-Path $SeedMarker) { Remove-Item $SeedMarker }
    Write-Ok 'Reset done. Abar shuru: .\studyaid.ps1 start'
}

# ---------------------------------------------------------------- dispatch

switch ($Command) {
    'help'    { Cmd-Help }
    'start'   { Start-App }
    'live'    { Start-App -Live }
    'stop'    { Invoke-Compose --profile public stop; Write-Ok 'Sob bondho.' }
    'down'    { Invoke-Compose --profile public down }
    'restart' { Invoke-Compose restart @Args2 }
    'status'  { Invoke-Compose --profile public ps; Show-Urls }
    'logs'    {
        if ($Args2) { docker compose --profile public logs -f --tail 200 @Args2 }
        else        { docker compose --profile public logs -f --tail 100 }
    }
    'rebuild' {
        Convert-ToLf $Entrypoint
        if ($Args2) { Invoke-Compose up -d --build @Args2 } else { Invoke-Compose up -d --build }
    }
    'migrate'        { Invoke-Compose exec backend php artisan migrate --force }
    'seed'           { Invoke-Compose exec backend php artisan db:seed --force }
    'artisan'        { Invoke-Compose exec backend php artisan @Args2 }
    'tinker'         { docker compose exec backend php artisan tinker }
    'shell'          {
        $svc = 'backend'
        if ($Args2) { $svc = $Args2[0] }
        docker compose exec $svc sh
    }
    'setup'          { Cmd-Setup }
    'domain'         { Cmd-Domain }
    'backup'         { Cmd-Backup }
    'import'         { Cmd-Import }
    'import-storage' { Cmd-ImportStorage }
    'reset'          { Cmd-Reset }
}
