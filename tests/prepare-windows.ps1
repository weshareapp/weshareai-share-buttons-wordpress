$ErrorActionPreference='Stop'
$testRoot=Join-Path $env:RUNNER_TEMP 'weshareai-svn-prepare'
python tests/prepare-fixture.py $testRoot
if($LASTEXITCODE -ne 0){throw 'Fixture failed'}
$fake=Join-Path $testRoot 'svn-fixture.exe'
$source=@'
using System;
using System.IO;
class SvnFixture {
 static void Copy(string a,string b){Directory.CreateDirectory(b);foreach(string f in Directory.GetFiles(a))File.Copy(f,Path.Combine(b,Path.GetFileName(f)));foreach(string d in Directory.GetDirectories(a))Copy(d,Path.Combine(b,Path.GetFileName(d)));}
 static int Main(string[] a){File.AppendAllText(Environment.GetEnvironmentVariable("WESHARE_SVN_LOG"),String.Join("|",a)+Environment.NewLine);if(a[0]=="info")Console.WriteLine("https://plugins.svn.wordpress.org/e-mailit");else if(a[0]=="copy")Copy(a[1],a[2]);else if(a[0]=="commit")return 99;return 0;}
}
'@
Add-Type -TypeDefinition $source -OutputAssembly $fake -OutputType ConsoleApplication
$env:WESHARE_SVN=$fake
$env:WESHARE_SVN_LOG=Join-Path $testRoot 'commands.log'
$env:WESHARE_BACKUP_ROOT=Join-Path $testRoot 'backups'
$cmd=Join-Path $testRoot 'payload\PREPARE-SVN.cmd'
$wc=Join-Path $testRoot 'wc'
& $cmd $wc
if($LASTEXITCODE -ne 0){throw "CMD preparation failed: $LASTEXITCODE"}
if((Test-Path (Join-Path $wc 'trunk\README.md')) -or (Test-Path (Join-Path $wc 'tags\15.1.0\README.md'))){throw 'Git-only file leaked into SVN release'}
if(!(Test-Path (Join-Path $wc '.svn\probe'))){throw 'Working-copy metadata changed'}
foreach($n in 1..10){$s=[IO.File]::ReadAllText((Join-Path $wc "assets\screenshot-$n.png"));if($s -ne "preserve-old-image-$n"){throw "Old screenshot changed: $n"}}
foreach($n in 11..16){$a=(Get-FileHash (Join-Path $wc "assets\screenshot-$n.png")).Hash;$b=(Get-FileHash (Join-Path $testRoot "payload\assets\screenshot-$n.png")).Hash;if($a -ne $b){throw "Screenshot mismatch: $n"}}
$trunk=[IO.File]::ReadAllText((Join-Path $wc 'trunk\readme.txt'))
$tag=[IO.File]::ReadAllText((Join-Path $wc 'tags\15.1.0\readme.txt'))
if($trunk -ne $tag -or !$trunk.Contains('16. Example after-share')){throw 'Tag captions differ'}
$log=Get-Content $env:WESHARE_SVN_LOG
if($log | Where-Object {$_ -match '^commit\|'}){throw 'Unexpected publication'}
if(@($log | Where-Object {$_ -match '^propset\|svn:mime-type\|image/png\|'}).Count -ne 6){throw 'Screenshot MIME types missing'}
Write-Host 'Windows CMD preparation passed: metadata, old screenshots, six new images, tag and no publication.'
