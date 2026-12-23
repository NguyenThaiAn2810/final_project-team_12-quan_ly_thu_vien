$ErrorActionPreference='Stop'
$name='Team12A-AcceptanceBatch'
if(Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue){Unregister-ScheduledTask -TaskName $name -Confirm:$false;Write-Output ('Removed '+$name)}else{Write-Output 'Acceptance task not present.'}
