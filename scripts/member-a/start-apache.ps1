param([int]$Port=8080,[string]$Xampp='D:\xampp',[string]$PhpDirectory='D:\xampp\php',[string]$RepoDirectory='', [switch]$ValidateOnly)
$ErrorActionPreference='Stop'
$repo=if($RepoDirectory){(Resolve-Path $RepoDirectory).Path}else{(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path}
$runtime=Join-Path $repo '.runtime\apache'
New-Item -ItemType Directory -Force -Path $runtime,(Join-Path $runtime 'logs'),(Join-Path $repo '.runtime\sessions'),(Join-Path $repo '.runtime\uploads') | Out-Null
$root=$repo.Replace('\','/');$apache=(Join-Path $Xampp 'apache').Replace('\','/');$php=$PhpDirectory.Replace('\','/')
if(-not(Test-Path -LiteralPath "$repo\.runtime\acceptance\db.php")){throw 'Run tests/acceptance/fixture.php prepare first.'}
$probe='<?php require __DIR__."/../../final-api/app/common/db.php"; header("Content-Type: application/json"); echo json_encode(["version"=>PHP_VERSION,"sapi"=>PHP_SAPI,"x64"=>PHP_INT_SIZE===8,"db_fixture"=>str_starts_with(db()->query("SELECT DATABASE()")->fetchColumn(),"quan_ly_thu_vien_test_a_"),"extensions"=>get_loaded_extensions()]);'
[IO.File]::WriteAllText((Join-Path $runtime 'runtime.php'),$probe,[Text.UTF8Encoding]::new($false))
$config=@"
ServerRoot "$apache"
Listen 127.0.0.1:$Port
ServerName 127.0.0.1:$Port
PidFile "$root/.runtime/apache/httpd.pid"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule alias_module modules/mod_alias.so
LoadModule env_module modules/mod_env.so
LoadModule log_config_module modules/mod_log_config.so
LoadFile "$php/php8ts.dll"
LoadModule php_module "$php/php8apache2_4.dll"
PHPIniDir "$php"
php_admin_value session.save_path "$root/.runtime/sessions"
php_admin_value upload_tmp_dir "$root/.runtime/uploads"
php_admin_flag display_errors Off
SetEnv LIBRARY_DB_CONFIG "$root/.runtime/acceptance/db.php"
SetEnv LIBRARY_MAIL_CONFIG "$root/.runtime/acceptance/mail.php"
ErrorLog "$root/.runtime/apache/logs/error.log"
CustomLog "$root/.runtime/apache/logs/access.log" "%h %t %m %U %>s"
LogLevel warn
TypesConfig "$apache/conf/mime.types"
DirectoryIndex index.html
DocumentRoot "$root/final-frontend/dist"
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory "$root/final-frontend/dist">
    Require local
    FallbackResource /index.html
</Directory>
Alias /app/controller/ "$root/final-api/app/controller/"
<Directory "$root/final-api/app/controller">
    Require local
    FallbackResource disabled
    <FilesMatch "\.php$">
        SetHandler application/x-httpd-php
    </FilesMatch>
</Directory>
Alias /web/avatar/ "$root/final-api/web/avatar/"
<Directory "$root/final-api/web/avatar">
    Require local
</Directory>
Alias /__acceptance_runtime.php "$root/.runtime/apache/runtime.php"
<Directory "$root/.runtime/apache">
    Require local
    <FilesMatch "\.php$">
        SetHandler application/x-httpd-php
    </FilesMatch>
</Directory>
"@
$configPath=Join-Path $runtime 'httpd.conf'
[IO.File]::WriteAllText($configPath,$config,[Text.UTF8Encoding]::new($false))
$executable=Join-Path $Xampp 'apache\bin\httpd.exe'
& $executable -t -f $configPath
if($LASTEXITCODE -ne 0){throw 'Apache config validation failed.'}
if(-not $ValidateOnly){
    $env:Path=$PhpDirectory+';'+$env:Path
    $process=Start-Process -FilePath $executable -ArgumentList '-f',('"'+$configPath+'"'),'-DFOREGROUND' -WindowStyle Hidden -PassThru
    Write-Output ('Apache fixture PID '+$process.Id+' at http://127.0.0.1:'+$Port)
}
