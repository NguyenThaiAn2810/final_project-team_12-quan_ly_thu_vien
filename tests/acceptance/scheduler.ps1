param([Parameter(Mandatory=$true)][string]$RepoDirectory,[string]$Php='D:\xampp\php\php.exe')
$ErrorActionPreference='Stop'
$repo=(Resolve-Path -LiteralPath $RepoDirectory).Path
$env:LIBRARY_DB_CONFIG=Join-Path $repo '.runtime\acceptance\db.php'
$fixtureJson=& $Php (Join-Path $repo 'tests\acceptance\fixture.php') scheduler-fixture
if($LASTEXITCODE -ne 0){throw 'Fixture creation failed.'}
$fixture=$fixtureJson|ConvertFrom-Json
$result=[ordered]@{id='SCHEDULER01';status='RUNNING';fixture_only=$true;repeat_interval='1 hour';run_level='Limited';removed=$false}
$resultFile=Join-Path $repo '.runtime\acceptance\scheduler-results.json'
$result|ConvertTo-Json|Set-Content -Encoding UTF8 $resultFile
try{
    & ([scriptblock]::Create([IO.File]::ReadAllText((Join-Path $repo 'scripts\member-a\register-batch-task.ps1')))) -RepoDirectory $repo -Php $Php -FixtureId $fixture.id -ApplyFixture
    $previousRun=(Get-ScheduledTaskInfo -TaskName 'Team12A-AcceptanceBatch').LastRunTime
    Start-ScheduledTask -TaskName 'Team12A-AcceptanceBatch'
    $finished=$false
    for($i=0;$i -lt 30;$i++){
        Start-Sleep -Seconds 1
        $info=Get-ScheduledTaskInfo -TaskName 'Team12A-AcceptanceBatch'
        $state=(Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch').State
        # Scheduler updates task state and LastTaskResult asynchronously.
        # 0x41301 is still running; 0x41303 has not run yet, even if State is Ready.
        if($info.LastRunTime -gt $previousRun -and $state -notin @('Running','Queued') -and $info.LastTaskResult -notin @(267009,267011)){$finished=$true;break}
    }
    $result.last_task_result=$info.LastTaskResult
    $result.last_state=[string]$state
    if(-not$finished -or $info.LastTaskResult -ne 0){throw 'Scheduler action failed or timed out.'}
    $remaining=& $Php (Join-Path $repo 'tests\acceptance\fixture.php') get-user $fixture.email
    if($remaining.Trim() -ne 'false'){throw 'Scheduler did not delete fixture.'}
    Write-Output 'SCHEDULER01: PASS'
    $result.status='PASS'
}catch{
    $result.status='FAIL'
    throw
}finally{
    $task=Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch' -ErrorAction SilentlyContinue
    if($task -and $task.State -in @('Running','Queued')){Stop-ScheduledTask -TaskName 'Team12A-AcceptanceBatch'}
    & ([scriptblock]::Create([IO.File]::ReadAllText((Join-Path $repo 'scripts\member-a\unregister-batch-task.ps1'))))
    $result.removed=-not[bool](Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch' -ErrorAction SilentlyContinue)
    $result|ConvertTo-Json|Set-Content -Encoding UTF8 $resultFile
}
if(Get-ScheduledTask -TaskName 'Team12A-AcceptanceBatch' -ErrorAction SilentlyContinue){throw 'Acceptance task was not removed.'}
