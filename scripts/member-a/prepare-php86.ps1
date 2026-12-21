param([Parameter(Mandatory=$true)][string]$RepoDirectory,[string]$Xampp='D:\xampp',[string]$Python='C:\Program Files\Python313\python.exe')
$ErrorActionPreference='Stop'
$repo=(Resolve-Path -LiteralPath $RepoDirectory).Path
$runtime=Join-Path $repo '.runtime';$target=Join-Path $runtime 'php86'
New-Item -ItemType Directory -Force -Path $runtime,$target | Out-Null
$archive=Join-Path $runtime 'php86.zip'
if(-not(Test-Path -LiteralPath $archive)){Invoke-WebRequest -UseBasicParsing -Uri 'https://downloads.php.net/~windows/releases/archives/php-8.6.1-nts-Win32-vs18-x64.zip' -OutFile $archive}
$expected='48dc7691fd204713785e348f1556abf799524ef53694d5b237de388342dbe397'
if((Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash.ToLower() -ne $expected){throw 'PHP archive checksum mismatch.'}
if(Test-Path -LiteralPath (Join-Path $target 'php.exe')){
    # Reuse a running verified runtime; never overwrite loaded Windows DLLs.
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zip=[IO.Compression.ZipFile]::OpenRead($archive)
    try{
        foreach($name in @('php.exe','php8.dll','ext/php_curl.dll','ext/php_pdo_mysql.dll','ext/php_mbstring.dll','ext/php_openssl.dll','ext/php_fileinfo.dll')){
            $entry=$zip.GetEntry($name);if(-not$entry){throw 'Expected PHP archive entry missing.'}
            $stream=$entry.Open();$hash=[Security.Cryptography.SHA256]::Create()
            try{$expectedFile=([BitConverter]::ToString($hash.ComputeHash($stream))).Replace('-','').ToLower()}finally{$stream.Dispose();$hash.Dispose()}
            $installed=Join-Path $target $name
            if(-not(Test-Path -LiteralPath $installed) -or (Get-FileHash -LiteralPath $installed -Algorithm SHA256).Hash.ToLower() -ne $expectedFile){throw 'Existing PHP runtime differs; stop its server before repairing it.'}
        }
    }finally{$zip.Dispose()}
}else{Expand-Archive -LiteralPath $archive -DestinationPath $target}
$installer=Join-Path $runtime 'vc_redist.x64.exe'
if(-not(Test-Path -LiteralPath $installer)){Invoke-WebRequest -UseBasicParsing -Uri 'https://aka.ms/vc14/vc_redist.x64.exe' -OutFile $installer}
$signature=Get-AuthenticodeSignature -LiteralPath $installer
if($signature.Status -ne 'Valid' -or $signature.SignerCertificate.Subject -notmatch 'Microsoft Corporation'){throw 'VC installer signature invalid.'}
$seven=Join-Path $runtime 'browser-tools\node_modules\7zip-bin\win\x64\7za.exe'
if(-not(Test-Path -LiteralPath $seven)){throw 'Install 7zip-bin@5.1.1 in .runtime/browser-tools first.'}
$extract=Join-Path $runtime 'vc-prepared'
& $Python (Join-Path $repo 'scripts\member-a\extract-vc.py') --installer $installer --sevenzip $seven --output $extract
if($LASTEXITCODE -ne 0){throw 'VC extraction failed.'}
$payloadDir=Join-Path $extract 'container-1'
foreach($file in Get-ChildItem -LiteralPath $payloadDir -File){
    $stream=[IO.File]::OpenRead($file.FullName);$header=New-Object byte[] 4;[void]$stream.Read($header,0,4);$stream.Dispose()
    if([Text.Encoding]::ASCII.GetString($header) -eq 'MSCF'){
        & $seven x $file.FullName ('-o'+(Join-Path $extract ('payload-'+$file.Name))) -y | Out-Null
        if($LASTEXITCODE -ne 0){throw 'VC payload extraction failed.'}
    }
}
$names=@('vcruntime140.dll','vcruntime140_1.dll','vcruntime140_threads.dll','msvcp140.dll','msvcp140_1.dll','msvcp140_2.dll','msvcp140_atomic_wait.dll','msvcp140_codecvt_ids.dll','concrt140.dll','vcomp140.dll')
foreach($file in Get-ChildItem -LiteralPath $extract -Recurse -File){
    if(-not$file.Name.EndsWith('.dll_amd64')){continue}
    $name=$file.Name.Replace('.dll_amd64','.dll');if($name -notin $names){continue}
    $sig=Get-AuthenticodeSignature -LiteralPath $file.FullName
    if($sig.Status -ne 'Valid' -or $sig.SignerCertificate.Subject -notmatch 'Microsoft Corporation'){throw 'VC DLL signature invalid.'}
    $destination=Join-Path $target $name
    if((Test-Path -LiteralPath $destination) -and (Get-FileHash -LiteralPath $destination).Hash -eq (Get-FileHash -LiteralPath $file.FullName).Hash){continue}
    Copy-Item -LiteralPath $file.FullName -Destination $destination
}
$root=$repo.Replace('\','/');$php=$target.Replace('\','/');$ca=(Join-Path $Xampp 'apache\bin\curl-ca-bundle.crt').Replace('\','/')
New-Item -ItemType Directory -Force -Path (Join-Path $runtime 'sessions'),(Join-Path $runtime 'uploads') | Out-Null
$ini=@"
extension_dir="$php/ext"
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_mysql
date.timezone=Asia/Ho_Chi_Minh
session.save_path="$root/.runtime/sessions"
upload_tmp_dir="$root/.runtime/uploads"
display_errors=Off
log_errors=On
error_log="$root/.runtime/php86-errors.log"
opcache.enable_cli=0
opcache.enable=0
curl.cainfo="$ca"
openssl.cafile="$ca"
"@
[IO.File]::WriteAllText((Join-Path $target 'php.ini'),$ini,[Text.UTF8Encoding]::new($false))
& (Join-Path $target 'php.exe') -v
if($LASTEXITCODE -ne 0){throw 'PHP86 did not start.'}
Write-Output 'PHP86 x64 NTS prepared with app-local signed VC DLLs. No system installation changed.'
