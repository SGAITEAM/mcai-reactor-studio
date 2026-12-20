param(
    [Parameter(Mandatory = $true)][string]$CloudflaredPath,
    [Parameter(Mandatory = $true)][System.Management.Automation.PSCredential]$Credential
)
$ErrorActionPreference = 'Stop'
$serviceRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$runtime = Join-Path $serviceRoot '.runtime'
$python = (Resolve-Path (Join-Path $serviceRoot '.venv\Scripts\python.exe')).Path
$cloudflared = (Resolve-Path -LiteralPath $CloudflaredPath).Path
foreach ($name in @('service.json', 'cloudflared.yml')) {
    if (-not (Test-Path -LiteralPath (Join-Path $runtime $name))) {
        throw "Missing deployment configuration: $name"
    }
}
# Same Windows user owns runtime files and runs both startup tasks.
$identity = [Security.Principal.WindowsIdentity]::GetCurrent().Name
if ($Credential.UserName -ne $identity) {
    throw "Use the current Windows account ($identity) so file permissions remain consistent."
}
$trigger = New-ScheduledTaskTrigger -AtStartup
$trigger.Delay = 'PT30S'
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -RestartCount 999 `
    -RestartInterval (New-TimeSpan -Minutes 1) -ExecutionTimeLimit ([TimeSpan]::Zero) `
    -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$actions = @{
    'MCAI-Inference' = New-ScheduledTaskAction -Execute $python -WorkingDirectory $serviceRoot `
        -Argument ('"{0}" --settings "{1}"' -f (Join-Path $serviceRoot 'serve.py'), (Join-Path $runtime 'service.json'))
    'MCAI-Tunnel' = New-ScheduledTaskAction -Execute $cloudflared -WorkingDirectory $serviceRoot `
        -Argument ('tunnel --config "{0}" run' -f (Join-Path $runtime 'cloudflared.yml'))
}
foreach ($name in $actions.Keys) {
    if (Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue) {
        throw "Task $name already exists. Review it before replacing it."
    }
}
$registered = @()
try {
    foreach ($name in @('MCAI-Inference', 'MCAI-Tunnel')) {
        Register-ScheduledTask -TaskName $name -Action $actions[$name] -Trigger $trigger `
            -Settings $settings -User $Credential.UserName `
            -Password $Credential.GetNetworkCredential().Password | Out-Null
        $registered += $name
    }
} catch {
    foreach ($name in $registered) {
        Unregister-ScheduledTask -TaskName $name -Confirm:$false
    }
    throw 'Startup task registration failed. Check Windows task permissions and account password.'
}
Write-Output 'Registered MCAI-Inference and MCAI-Tunnel. Start explicitly after checking Cloudflare Access.'
