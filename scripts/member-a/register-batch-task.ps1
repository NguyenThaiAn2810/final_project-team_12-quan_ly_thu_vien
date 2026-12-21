param([Parameter(Mandatory=$true)][string]$RepoDirectory,[string]$Php='D:\xampp\php\php.exe',[int]$FixtureId=0,[switch]$ApplyFixture)
$ErrorActionPreference='Stop'
$repo=(Resolve-Path -LiteralPath $RepoDirectory).Path
$config=Join-Path $repo '.runtime\acceptance\db.php'
if(-not(Test-Path -LiteralPath $config)){throw 'Acceptance fixture config required.'}
if($ApplyFixture -and $FixtureId -lt 1){throw 'Apply chỉ cho phép với một ID fixture cụ thể.'}
$name='Team12A-AcceptanceBatch'
$mode=if($ApplyFixture){'--apply --id='+$FixtureId}else{'--dry-run'}
$batch=Join-Path $repo 'final-api\batch\delete_inactive_users.php'
# Chỉ config fixture acceptance; không đăng ký tác vụ áp dụng trên database thật.
$guard=Join-Path $repo 'tests\acceptance\fixture.php'
$code='$env:LIBRARY_DB_CONFIG='''+$config.Replace("'","''")+'''; & '''+$Php.Replace("'","''")+''' '''+$guard.Replace("'","''")+''' check; if($LASTEXITCODE -ne 0){exit 1}; & '''+$Php.Replace("'","''")+''' '''+$batch.Replace("'","''")+''' '+$mode+'; exit $LASTEXITCODE'
$action=New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -Command "'+$code+'"') -WorkingDirectory $repo
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddHours(1) -RepetitionInterval (New-TimeSpan -Hours 1)
$settings=New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 5)
$principal=New-ScheduledTaskPrincipal -UserId ([Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
Register-ScheduledTask -TaskName $name -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Description 'Team12 A acceptance fixture only; no production data.' -Force | Out-Null
Write-Output ('Registered '+$name+' ('+$mode+')')
