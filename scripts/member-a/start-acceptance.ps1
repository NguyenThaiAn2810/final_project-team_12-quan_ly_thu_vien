param([Parameter(Mandatory=$true)][string]$RepoDirectory,[string]$Xampp='D:\xampp')
$ErrorActionPreference='Stop'
$repo=(Resolve-Path -LiteralPath $RepoDirectory).Path
function Listening([int]$Port){return [bool](Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue)}
if(-not(Test-Path -LiteralPath (Join-Path $repo '.runtime\acceptance\db.php'))){throw 'Prepare fixture database first; never recreate an existing database.'}
if(-not(Listening 3307)){
    Start-Process -FilePath (Join-Path $Xampp 'mysql\bin\mysqld.exe') -ArgumentList ('--defaults-file="'+$repo+'\.runtime\mysql\my.ini"'),'--bind-address=127.0.0.1','--port=3307' -WindowStyle Hidden | Out-Null
    for($i=0;$i -lt 30 -and -not(Listening 3307);$i++){Start-Sleep -Milliseconds 250}
}
if(-not(Listening 3307)){throw 'Fixture MariaDB failed to start.'}
if(-not(Listening 8025)){
    Start-Process -FilePath (Join-Path $repo '.runtime\mailpit\mailpit.exe') -ArgumentList '--listen','127.0.0.1:8025','--smtp','127.0.0.1:1025','--database',('"'+$repo+'\.runtime\mailpit.db"'),'--disable-version-check' -WindowStyle Hidden -RedirectStandardError (Join-Path $repo '.runtime\mailpit.log') | Out-Null
}
if(-not(Listening 8080)){
    & ([scriptblock]::Create([IO.File]::ReadAllText((Join-Path $repo 'scripts\member-a\start-apache.ps1')))) -RepoDirectory $repo -Xampp $Xampp -PhpDirectory (Join-Path $Xampp 'php')
}
if(-not(Listening 8086)){
    $env:LIBRARY_DB_CONFIG=Join-Path $repo '.runtime\acceptance\db.php'
    $env:LIBRARY_MAIL_CONFIG=Join-Path $repo '.runtime\acceptance\mail.php'
    Start-Process -FilePath (Join-Path $repo '.runtime\php86\php.exe') -ArgumentList '-d','opcache.enable=0','-S','127.0.0.1:8086','-t',('"'+$repo+'\final-api"') -WindowStyle Hidden -RedirectStandardError (Join-Path $repo '.runtime\php86-server.log') | Out-Null
}
Write-Output 'Acceptance services: DB3307, Mailpit8025/1025, Apache8080, PHP86 HTTP8086 (all loopback).'
