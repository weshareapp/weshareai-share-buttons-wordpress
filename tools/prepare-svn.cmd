@echo off
setlocal
if not defined WESHARE_SVN set "WESHARE_SVN=C:\Program Files\SlikSvn\bin\svn.exe"
set "SVN=%WESHARE_SVN%"
set "WESHARE_WC=C:\wp-svn\e-mailit"
set "WESHARE_RELEASE_DIR=%~dp0"
if not "%~1"=="" set "WESHARE_WC=%~1"
if not exist "%SVN%" goto :fail
if not exist "%WESHARE_WC%\.svn" goto :fail
if not exist "%~dp0trunk\emailit_widget.php" goto :fail
set "STATUS_FILE=%TEMP%\weshareai-status-%RANDOM%.txt"
"%SVN%" info --show-item url "%WESHARE_WC%" > "%STATUS_FILE%"
if errorlevel 1 goto :fail
findstr /x /l /c:"https://plugins.svn.wordpress.org/e-mailit" "%STATUS_FILE%" >nul
if errorlevel 1 goto :wrongrepo
"%SVN%" status "%WESHARE_WC%" > "%STATUS_FILE%"
if errorlevel 1 goto :fail
for %%F in ("%STATUS_FILE%") do if %%~zF GTR 0 goto :dirty
"%SVN%" update "%WESHARE_WC%" --depth immediates
if errorlevel 1 goto :fail
"%SVN%" update "%WESHARE_WC%\trunk"
if errorlevel 1 goto :fail
"%SVN%" update "%WESHARE_WC%\assets" --depth files
if errorlevel 1 goto :fail
"%SVN%" update "%WESHARE_WC%\tags" --depth immediates
if errorlevel 1 goto :fail
if exist "%WESHARE_WC%\tags\15.1.0" goto :tag_exists
rem Compare installed SVN source with the reviewed 15.0.0 baseline; no overwrite on drift.
powershell -NoProfile -Command "$ErrorActionPreference='Stop'; $m=Get-Content -Raw -LiteralPath (Join-Path $env:WESHARE_RELEASE_DIR 'baseline.json') | ConvertFrom-Json; $sha=[Security.Cryptography.SHA256]::Create(); foreach($p in $m.PSObject.Properties){$f=Join-Path $env:WESHARE_WC ('trunk\'+$p.Name); if(!(Test-Path -LiteralPath $f)){throw ('Missing baseline file: '+$p.Name)}; $s=[IO.File]::ReadAllText($f).Replace([string][char]13+[char]10,[string][char]10).TrimEnd()+[char]10; $h=([BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($s)))).Replace('-','').ToLowerInvariant(); if($h -ne $p.Value){throw ('SVN differs from reviewed baseline: '+$p.Name)}}; Write-Host 'Baseline verified.'"
if errorlevel 1 goto :fail
if not defined WESHARE_BACKUP_ROOT set "WESHARE_BACKUP_ROOT=C:\wp-svn\e-mailit-backups"
set "BACKUP=%WESHARE_BACKUP_ROOT%\before-15.1.0-%RANDOM%"
if exist "%BACKUP%" goto :fail
robocopy "%WESHARE_WC%\trunk" "%BACKUP%" /E /COPY:DAT /R:1 /W:1 /XD .svn >nul
if errorlevel 8 goto :fail
robocopy "%WESHARE_WC%\assets" "%BACKUP%-assets" /E /COPY:DAT /R:1 /W:1 /XD .svn >nul
if errorlevel 8 goto :fail
echo Backup: %BACKUP%
echo Assets backup: %BACKUP%-assets
rem Copy only the explicit release manifest; Git-only or stale extraction files are ignored.
powershell -NoProfile -Command "$ErrorActionPreference='Stop'; $m=Get-Content -Raw -LiteralPath (Join-Path $env:WESHARE_RELEASE_DIR 'manifest.json') | ConvertFrom-Json; foreach($p in $m.PSObject.Properties){$s=Join-Path $env:WESHARE_RELEASE_DIR ('trunk\'+$p.Name); $d=Join-Path $env:WESHARE_WC ('trunk\'+$p.Name); [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($d)) | Out-Null; Copy-Item -LiteralPath $s -Destination $d -Force}"
if errorlevel 1 goto :fail
robocopy "%~dp0assets" "%WESHARE_WC%\assets" /E /COPY:DAT /R:1 /W:1
if errorlevel 8 goto :fail
rem Verify the copied release files against the packaged hashes.
powershell -NoProfile -Command "$ErrorActionPreference='Stop'; $m=Get-Content -Raw -LiteralPath (Join-Path $env:WESHARE_RELEASE_DIR 'manifest.json') | ConvertFrom-Json; foreach($p in $m.PSObject.Properties){$f=Join-Path $env:WESHARE_WC ('trunk\'+$p.Name); if((Get-FileHash -LiteralPath $f -Algorithm SHA256).Hash.ToLowerInvariant() -ne $p.Value){throw ('Release hash mismatch: '+$p.Name)}}; Write-Host 'Release files verified.'"
if errorlevel 1 goto :fail
"%SVN%" add --parents --force "%WESHARE_WC%\trunk\assets\css\weshareai-runtime.css" "%WESHARE_WC%\trunk\runtime-src\RUNTIME_PROVENANCE.json"
if errorlevel 1 goto :fail
call :add_shot 11
if errorlevel 1 goto :fail
call :add_shot 12
if errorlevel 1 goto :fail
call :add_shot 13
if errorlevel 1 goto :fail
call :add_shot 14
if errorlevel 1 goto :fail
call :add_shot 15
if errorlevel 1 goto :fail
call :add_shot 16
if errorlevel 1 goto :fail
powershell -NoProfile -Command "$ErrorActionPreference='Stop'; $m=Get-Content -Raw -LiteralPath (Join-Path $env:WESHARE_RELEASE_DIR 'assets-manifest.json') | ConvertFrom-Json; foreach($p in $m.PSObject.Properties){$f=Join-Path $env:WESHARE_WC ('assets\'+$p.Name); if((Get-FileHash -LiteralPath $f -Algorithm SHA256).Hash.ToLowerInvariant() -ne $p.Value){throw ('Screenshot hash mismatch: '+$p.Name)}}; Write-Host 'All six screenshot files verified.'"
if errorlevel 1 goto :fail
"%SVN%" copy "%WESHARE_WC%\trunk" "%WESHARE_WC%\tags\15.1.0"
if errorlevel 1 goto :fail
"%SVN%" status "%WESHARE_WC%\trunk" "%WESHARE_WC%\tags\15.1.0" "%WESHARE_WC%\assets"
echo.
echo PREPARED ONLY. Nothing has been published to WordPress.org.
echo Test e-mailit.15.1.0.zip on a test WordPress installation before the final commit.
echo Then run:
echo "%SVN%" commit "%WESHARE_WC%\trunk" "%WESHARE_WC%\tags\15.1.0" "%WESHARE_WC%\assets" -m "Release 15.1.0: updated bundled Universal Share Menu"
exit /b 0
:add_shot
"%SVN%" add --force "%WESHARE_WC%\assets\screenshot-%1.png"
if errorlevel 1 exit /b 1
"%SVN%" propset svn:mime-type image/png "%WESHARE_WC%\assets\screenshot-%1.png"
exit /b %errorlevel%
:dirty
echo Working copy has local changes. No files have been overwritten.
type "%STATUS_FILE%"
exit /b 1
:wrongrepo
echo Repository URL verification failed. No files have been overwritten.
type "%STATUS_FILE%"
exit /b 1
:tag_exists
echo Tag 15.1.0 already exists. No files have been overwritten.
exit /b 1
:fail
echo Preparation was not completed. Existing SVN history is preserved. Send this output to Orion.
exit /b 1
