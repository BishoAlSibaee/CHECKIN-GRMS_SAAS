<#
 A full test copy of GRMS on this computer: its own database (grms_staging), its own hotel (slug "staging", node "staging" in Firebase), the server on
 http://127.0.0.1:8000 (the debug builds of the Android apps already point there; run  adb reverse tcp:8000 tcp:8000  for a phone or a tablet).
 It never touches the database "grms" (the script refuses).

   .\staging.ps1 setup    create the database, migrate, add the hotel, start the server, fill the hotel through the API
   .\staging.ps1 start    start the server of the test copy (stops what listens on port 8000 first)
   .\staging.ps1 stop     stop it
   .\staging.ps1 status   what is running
#>
param([ValidateSet('setup', 'start', 'stop', 'status')][string]$Command = 'status')

$Back = (Resolve-Path "$PSScriptRoot\..\..").Path
$Db = 'grms_staging'
$Port = 8000
if ($Db -eq 'grms') { throw 'this script never uses the database grms' }

function Artisan {
    $env:DB_DATABASE = $Db
    Push-Location $Back
    try { & php artisan @args } finally { Pop-Location }
}

function Stop-Server {
    Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
}

function Start-Server {
    Stop-Server
    $env:DB_DATABASE = $Db
    # no real text message from the test copy: nothing is sent, the text is written in storage/logs/laravel.log
    $env:SMS_LOG_ONLY = '1'
    $log = "$PSScriptRoot\server.log"
    Start-Process -FilePath php -ArgumentList @('-S', "127.0.0.1:$Port", '-t', 'public') -WorkingDirectory $Back -RedirectStandardError $log -WindowStyle Hidden
    # the reception (4203) and the guest app (4204) as built static pages with the address of this server
    foreach ($site in @(@{ Port = 4203; Root = (Join-Path $PSScriptRoot 'www/reception') }, @{ Port = 4204; Root = (Join-Path $PSScriptRoot 'www/guest/browser') }, @{ Port = 4205; Root = (Join-Path $PSScriptRoot 'www/admin/browser') })) {
        Get-NetTCPConnection -LocalPort $site.Port -State Listen -ErrorAction SilentlyContinue | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
        if (Test-Path $site.Root) {
            # a small node server (the built-in server of php answers one request at a time and the browser resets the others)
            Start-Process -FilePath node -ArgumentList @('"' + (Join-Path $PSScriptRoot 'static.js') + '"', $site.Port, ('"' + $site.Root + '"')) -WindowStyle Hidden
        }
    }
    Start-Sleep -Seconds 2
    Write-Host "server of the test copy: http://127.0.0.1:$Port  (database $Db)"
    Write-Host "reception: http://localhost:4203    guest app: http://localhost:4204    dashboard: http://localhost:4205"
}

switch ($Command) {
    'setup' {
        $code = "require 'vendor/autoload.php'; (Dotenv\Dotenv::createImmutable(getcwd()))->load(); `$p = new PDO('mysql:host='.`$_ENV['DB_HOST'].';port='.`$_ENV['DB_PORT'], `$_ENV['DB_USERNAME'], `$_ENV['DB_PASSWORD']); `$p->exec('CREATE DATABASE IF NOT EXISTS $Db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); echo 'database $Db is there';"
        Push-Location $Back
        & php -r $code
        Pop-Location
        Write-Host ''
        Artisan migrate --force
        Artisan hotel:create 'Staging Hotel' --slug=staging --firebase-prefix=staging
        Artisan hotel:admin staging --name='Staging Admin' --job-number=9001 --mobile=500000001 --password='Staging-12345'
        Artisan admin:create staging@example.test 'Staging Operator' --password='Staging-Operator-12345'
        Start-Server
        & python "$PSScriptRoot\seed_staging.py"
    }
    'start' { Start-Server }
    'stop' { Stop-Server; Write-Host 'stopped' }
    'status' {
        Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue | ForEach-Object { Write-Host "port $Port is used by process $($_.OwningProcess)" }
        Artisan hotel:list
    }
}
