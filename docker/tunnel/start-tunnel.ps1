# Public HTTPS access to the local Medixa stack through free Cloudflare quick tunnels
# (for testing on phones and building the mobile app). Demo data only.
#
#   powershell -ExecutionPolicy Bypass -File docker\tunnel\start-tunnel.ps1
#
# Quick-tunnel addresses change every time, so this script:
#   1. stops old tunnels and starts two new ones: Medixa (8100) and the TinyURL service (8020)
#   2. sets APP_URL in .env.docker and SHORT_URL_BASE in tinyurl-service/.env to the new addresses
#   3. reloads the containers and remakes the QR / wristband short links
# Needs cloudflared (winget install Cloudflare.cloudflared) and both Docker stacks running.

$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..\..')
$cf = @('C:\Program Files (x86)\cloudflared\cloudflared.exe', 'C:\Program Files\cloudflared\cloudflared.exe') |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $cf) { $cf = (Get-Command cloudflared -ErrorAction Stop).Source }

$logs = Join-Path $root 'storage\tunnel'
New-Item -ItemType Directory -Force $logs | Out-Null
Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force

function Start-QuickTunnel([string]$name, [int]$port) {
    $log = Join-Path $logs "$name.log"
    Remove-Item $log -ErrorAction SilentlyContinue
    Start-Process -FilePath $cf -ArgumentList 'tunnel', '--no-autoupdate', '--url', "http://localhost:$port" `
        -RedirectStandardError $log -RedirectStandardOutput (Join-Path $logs "$name.out") -WindowStyle Hidden
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Seconds 1
        $m = Select-String -Path $log -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($m) { return $m.Matches[0].Value }
    }
    throw "No tunnel address for $name. See $log"
}

function Set-EnvValue([string]$file, [string]$key, [string]$value) {
    $text = [IO.File]::ReadAllText($file)
    if ($text -match "(?m)^$key=.*$") { $text = [regex]::Replace($text, "(?m)^$key=.*$", "$key=$value") }
    else { $text = $text.TrimEnd() + "`n$key=$value`n" }
    [IO.File]::WriteAllText($file, $text)
}

$medixa = Start-QuickTunnel 'medixa' 8100
$short = Start-QuickTunnel 'shortlinks' 8020

Set-EnvValue (Join-Path $root '.env.docker') 'APP_URL' $medixa
Set-EnvValue (Join-Path $root 'tinyurl-service\.env') 'SHORT_URL_BASE' $short

Push-Location $root
docker compose up -d app queue scheduler | Out-Null
Pop-Location
Push-Location (Join-Path $root 'tinyurl-service')
docker compose up -d | Out-Null
Pop-Location
Start-Sleep -Seconds 10
docker exec tinyurl-service-app php artisan config:clear | Out-Null
docker exec medixa-app php artisan config:clear | Out-Null
docker exec medixa-app php artisan medixa:short-links --force

Write-Host ''
Write-Host "Medixa (website, admin, API): $medixa"
Write-Host "Short links:                  $short"
Write-Host "Mobile app API base:          $medixa/api/v1"
