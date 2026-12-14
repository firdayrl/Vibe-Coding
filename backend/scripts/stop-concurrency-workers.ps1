$ErrorActionPreference = 'Stop'
$backendPath = Split-Path -Parent $PSScriptRoot
$manifestPath = Join-Path $backendPath 'storage\framework\concurrency-demo-workers.json'

if (-not (Test-Path -LiteralPath $manifestPath -PathType Leaf)) {
    Write-Output 'No concurrency worker manifest exists; nothing to stop.'
    return
}

$entries = ConvertFrom-Json -InputObject (Get-Content -LiteralPath $manifestPath -Raw)
$targets = New-Object 'System.Collections.Generic.List[object]'

foreach ($entry in $entries) {
    $process = Get-CimInstance Win32_Process -Filter "ProcessId=$($entry.process_id)" -ErrorAction SilentlyContinue
    if (-not $process) {
        continue
    }

    $expectedServer = "-S 127.0.0.1:$($entry.port)"
    $expectedRouter = [System.IO.Path]::GetFullPath((Join-Path $backendPath 'public\index.php'))
    if ($process.ExecutablePath -ne $entry.php_path -or $process.CommandLine -notlike "*$expectedServer*" -or $process.CommandLine -notlike "*$expectedRouter*" -or [System.IO.Path]::GetFullPath($entry.router_path) -ne $expectedRouter) {
        throw "PID $($entry.process_id) no longer matches the recorded worker. Nothing was stopped."
    }

    $targets.Add([pscustomobject]@{
        process_id = [int]$entry.process_id
        port = [int]$entry.port
    })
}

foreach ($target in $targets) {
    Stop-Process -Id $target.process_id -Force
}

foreach ($target in $targets) {
    $deadline = (Get-Date).AddSeconds(5)
    do {
        $remaining = Get-CimInstance Win32_Process -Filter "ProcessId=$($target.process_id)" -ErrorAction SilentlyContinue
        if (-not $remaining) {
            break
        }
        Start-Sleep -Milliseconds 200
    } while ((Get-Date) -lt $deadline)

    if ($remaining) {
        throw "Worker PID $($target.process_id) on port $($target.port) did not stop."
    }
    Write-Output "Stopped worker on port $($target.port) (PID $($target.process_id))."
}

Remove-Item -LiteralPath $manifestPath -Force
