param([Parameter(Mandatory=$true)][string]$RepoDirectory,[string]$Php='D:\xampp\php\php.exe')
$ErrorActionPreference='Stop'
$repo=(Resolve-Path -LiteralPath $RepoDirectory).Path
$env:LIBRARY_DB_CONFIG=Join-Path $repo '.runtime\acceptance\db.php'
$fixtureJson=& $Php (Join-Path $repo 'tests\acceptance\fixture.php') scheduler-fixture
if($LASTEXITCODE -ne 0){throw 'Fixture creation failed.'}
$fixture=$fixtureJson|ConvertFrom-Json
try{
    & ([scriptblock]::Create([IO.File]::ReadAllText((Join-Path $repo 'scripts\member-a\register-batch-task.ps1')))) -RepoDirectory $repo -Php $Php -FixtureId $fixture.id -ApplyFixture
    Start-ScheduledTask -TaskName 'Team12A-AcceptanceBatch'
    $finished=$false
    for($i=0;$i -lt 30;$i++){
        Start-Sleep -Seconds 1
        $info=Get-ScheduledTaskInfo -TaskName 'Team12A-AcceptanceBatch'
        $state=(Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch').State
        if($info.LastRunTime -gt (Get-Date).AddMinutes(-2) -and $state -ne 'Running'){$finished=$true;break}
    }
    if(-not$finished -or $info.LastTaskResult -ne 0){throw 'Scheduler action failed or timed out.'}
    $remaining=& $Php (Join-Path $repo 'tests\acceptance\fixture.php') get-user $fixture.email
    if($remaining.Trim() -ne 'false'){throw 'Scheduler did not delete fixture.'}
    Write-Output 'SCHEDULER01: PASS'
    $result=[ordered]@{id='SCHEDULER01';status='PASS';last_task_result=$info.LastTaskResult;fixture_only=$true;repeat_interval='1 hour';run_level='Limited'}
}finally{
    & ([scriptblock]::Create([IO.File]::ReadAllText((Join-Path $repo 'scripts\member-a\unregister-batch-task.ps1'))))
}
if(Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch' -ErrorAction SilentlyContinue){throw 'Acceptance task was not removed.'}
$result.removed=$true
$result|ConvertTo-Json|Set-Content -Encoding UTF8 (Join-Path $repo '.runtime\acceptance\scheduler-results.json')
