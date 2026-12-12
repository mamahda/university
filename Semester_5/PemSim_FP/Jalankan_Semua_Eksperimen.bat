@echo off
REM Menjalankan semua eksperimen JaamSim secara batch (hasil: file .dat dengan nama sama seperti .cfg)
REM 2 = Model utama baseline, 3 = Model utama 64 skenario,
REM 4 = Model alternatif baseline, 5 = Model alternatif 64 skenario.
setlocal
set "JRE="
for /d %%D in ("%USERPROFILE%\.vscode\extensions\redhat.java-*") do (
  for /d %%J in ("%%D\jre\*") do set "JRE=%%J"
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
for %%F in (2_ModelUtama_Baseline_10rep.cfg 3_ModelUtama_64Skenario_10rep.cfg 4_ModelAlternatif_TTFProses_Baseline_10rep.cfg 5_ModelAlternatif_TTFProses_64Skenario_10rep.cfg) do (
  echo Menjalankan %%F ...
  start "" /wait "%JAAMSIM%" "%~dp0%%F" -b
)
echo Selesai. Cek file .dat di folder ini.
endlocal
