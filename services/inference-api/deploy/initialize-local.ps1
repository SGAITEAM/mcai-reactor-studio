$ErrorActionPreference = 'Stop'
$serviceRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$runtime = Join-Path $serviceRoot '.runtime'
New-Item -ItemType Directory -Path $runtime -Force | Out-Null
$identity = [Security.Principal.WindowsIdentity]::GetCurrent().Name
& icacls.exe $runtime /inheritance:r /grant:r "${identity}:(OI)(CI)F" '*S-1-5-18:(OI)(CI)F' '*S-1-5-32-544:(OI)(CI)F' | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Could not restrict runtime directory permissions.' }
& (Join-Path $serviceRoot '.venv\Scripts\python.exe') (Join-Path $PSScriptRoot 'prepare_local.py')
if ($LASTEXITCODE -ne 0) { throw 'Local service preparation failed.' }
