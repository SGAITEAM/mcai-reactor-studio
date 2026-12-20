param([ValidateSet('Status', 'Start', 'Stop', 'Restart', 'Logs')][string]$Action = 'Status')
$ErrorActionPreference = 'Stop'
$runtime = Join-Path $PSScriptRoot '..\.runtime'
$names = @('MCAI-Inference', 'MCAI-Tunnel')
if ($Action -in @('Stop', 'Restart')) {
    foreach ($name in @('MCAI-Tunnel', 'MCAI-Inference')) { Stop-ScheduledTask -TaskName $name }
}
if ($Action -in @('Start', 'Restart')) {
    foreach ($name in $names) { Start-ScheduledTask -TaskName $name }
}
if ($Action -eq 'Logs') {
    foreach ($name in @('api.log', 'tunnel.log')) {
        $path = Join-Path $runtime $name
        if (Test-Path -LiteralPath $path) { Get-Content -LiteralPath $path -Tail 40 }
    }
    return
}
foreach ($name in $names) {
    $task = Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
    if ($task) {
        $info = Get-ScheduledTaskInfo -TaskName $name
        [PSCustomObject]@{ Task = $name; State = $task.State; LastResult = $info.LastTaskResult; LastRun = $info.LastRunTime }
    } else { Write-Output "$name is not registered." }
}
$file = Join-Path $runtime 'service.json'
if (Test-Path -LiteralPath $file) {
    $settings = Get-Content -LiteralPath $file -Raw | ConvertFrom-Json
    try {
        $response = Invoke-RestMethod "http://127.0.0.1:$($settings.port)/health" -TimeoutSec 5 `
            -Headers @{ Authorization = "Bearer $($settings.api_key)" }
        Write-Output "Local model status: $($response.status)"
    } catch { Write-Output 'Local model is unavailable or authorization failed.' }
}
