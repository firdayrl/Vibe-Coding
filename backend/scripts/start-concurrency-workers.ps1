param(
    [string]$PhpPath = 'C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe'
)

$ErrorActionPreference = 'Stop'
$backendPath = Split-Path -Parent $PSScriptRoot
$publicPath = Join-Path $backendPath 'public'
$routerPath = Join-Path $publicPath 'index.php'
$storagePath = Join-Path $backendPath 'storage\framework'
$logPath = Join-Path $backendPath 'storage\logs'
$manifestPath = Join-Path $storagePath 'concurrency-demo-workers.json'
$ports = 8010..8017

if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw "PHP executable not found: $PhpPath"
}

$phpVersionId = & $PhpPath -r 'echo PHP_VERSION_ID;'
if ($LASTEXITCODE -ne 0 -or [int]$phpVersionId -lt 80300) {
    throw "Concurrency workers require PHP 8.3 or newer. Detected PHP_VERSION_ID=$phpVersionId."
}

$pdoDriversJson = & $PhpPath -r 'echo json_encode(PDO::getAvailableDrivers());'
$pdoDriversExitCode = $LASTEXITCODE
if ($pdoDriversExitCode -ne 0 -or $pdoDriversJson -notmatch '"mysql"') {
    throw 'The selected PHP executable must have PDO MySQL enabled for the workers to use the application database.'
}

if (Test-Path -LiteralPath $manifestPath) {
    $existingEntries = ConvertFrom-Json -InputObject (Get-Content -LiteralPath $manifestPath -Raw)
    foreach ($entry in $existingEntries) {
        $process = Get-CimInstance Win32_Process -Filter "ProcessId=$($entry.process_id)" -ErrorAction SilentlyContinue
        if ($process) {
            $expectedServer = "-S 127.0.0.1:$($entry.port)"
            $expectedRouter = [System.IO.Path]::GetFullPath($routerPath)
            if ($process.ExecutablePath -ne $entry.php_path -or $process.CommandLine -notlike "*$expectedServer*" -or $process.CommandLine -notlike "*$expectedRouter*" -or [System.IO.Path]::GetFullPath($entry.router_path) -ne $expectedRouter) {
                throw "PID manifest does not match process $($entry.process_id); refusing to replace it."
            }
            throw "Concurrency workers already appear to be running. Stop them with .\scripts\stop-concurrency-workers.ps1 first."
        }
    }

    Remove-Item -LiteralPath $manifestPath -Force
}

$listener = $null
foreach ($port in $ports) {
    try {
        $listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Parse('127.0.0.1'), $port)
        $listener.Start()
        $listener.Stop()
        $listener = $null
    } catch {
        if ($listener) {
            $listener.Stop()
            $listener = $null
        }
        throw "Port $port is already occupied. No worker was started."
    }
}

$null = New-Item -ItemType Directory -Force -Path $storagePath
$null = New-Item -ItemType Directory -Force -Path $logPath
$startedWorkers = New-Object 'System.Collections.Generic.List[object]'

function Save-WorkerManifest {
    param([object[]]$Entries)
    ConvertTo-Json -InputObject @($Entries) | Set-Content -LiteralPath $manifestPath -Encoding UTF8
}

function Stop-StartedWorkers {
    foreach ($entry in $startedWorkers) {
        $process = Get-CimInstance Win32_Process -Filter "ProcessId=$($entry.process_id)" -ErrorAction SilentlyContinue
        $expectedRouter = [System.IO.Path]::GetFullPath($routerPath)
        if ($process -and $process.ExecutablePath -eq $entry.php_path -and $process.CommandLine -like "*-S 127.0.0.1:$($entry.port)*" -and $process.CommandLine -like "*$expectedRouter*") {
            Stop-Process -Id $entry.process_id -Force -ErrorAction SilentlyContinue
        }
    }
}

try {
    foreach ($port in $ports) {
        $stdout = Join-Path $logPath "concurrency-worker-$port.stdout.log"
        $stderr = Join-Path $logPath "concurrency-worker-$port.stderr.log"
        $arguments = "-S 127.0.0.1:$port -t `"$publicPath`" `"$routerPath`""
        $process = Start-Process `
            -FilePath $PhpPath `
            -ArgumentList $arguments `
            -WorkingDirectory $backendPath `
            -WindowStyle Hidden `
            -RedirectStandardOutput $stdout `
            -RedirectStandardError $stderr `
            -PassThru

        $entry = [pscustomobject]@{
            port = $port
            process_id = $process.Id
            php_path = (Resolve-Path -LiteralPath $PhpPath).Path
            router_path = (Resolve-Path -LiteralPath $routerPath).Path
        }
        $startedWorkers.Add($entry)
        Save-WorkerManifest -Entries $startedWorkers.ToArray()
    }

    foreach ($port in $ports) {
        $ready = $false
        $deadline = (Get-Date).AddSeconds(20)
        while ((Get-Date) -lt $deadline) {
            try {
                $response = Invoke-WebRequest `
                    -UseBasicParsing `
                    -Uri "http://127.0.0.1:$port/api/v1/events" `
                    -TimeoutSec 2
                if ($response.StatusCode -eq 200) {
                    $ready = $true
                    break
                }
            } catch {
                Start-Sleep -Milliseconds 500
            }
        }

        if (-not $ready) {
            throw "Worker on port $port did not serve the CampusEvent API."
        }
    }

    foreach ($entry in $startedWorkers) {
        Write-Output "Worker ready: http://127.0.0.1:$($entry.port) (PID $($entry.process_id))"
    }
    Write-Output "Stop these workers after the demo with: .\scripts\stop-concurrency-workers.ps1"
} catch {
    Stop-StartedWorkers
    if (Test-Path -LiteralPath $manifestPath) {
        Remove-Item -LiteralPath $manifestPath -Force
    }
    throw
}
