@echo off
setlocal
REM Launcher JaamSim 2026-08: butuh Java 17+. Java default di PC ini Java 8,
REM jadi pakai JRE 25 bawaan ekstensi VS Code "redhat.java".
set "JRE="
for /d %%D in ("%USERPROFILE%\.vscode\extensions\redhat.java-*") do (
  for /d %%J in ("%%D\jre\*") do set "JRE=%%J"
)
if not defined JRE (
  echo JRE 17+ tidak ditemukan. Install Java 17+ ^(mis. Eclipse Temurin 17^) lalu jalankan JaamSim langsung.
  pause
  exit /b 1
)
set "EXE4J_JAVA_HOME=%JRE%"
set "INSTALL4J_JAVA_HOME_OVERRIDE=%JRE%"
set "JAVA_HOME=%JRE%"
set "PATH=%JRE%\bin;%PATH%"
REM Cari JaamSim2026-08.exe: di folder ini dulu, kalau tidak ada pakai D:\Download
set "JAAMSIM=%~dp0JaamSim2026-08.exe"
if not exist "%JAAMSIM%" set "JAAMSIM=D:\Download\JaamSim2026-08.exe"
if not exist "%JAAMSIM%" (
  echo JaamSim2026-08.exe tidak ditemukan. Taruh file exe-nya di folder ini atau di D:\Download.
  pause
  exit /b 1
)
cd /d "%~dp0"
start "" "%JAAMSIM%" %*
endlocal
