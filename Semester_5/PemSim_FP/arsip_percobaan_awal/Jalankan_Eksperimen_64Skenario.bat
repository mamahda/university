@echo off
REM Menjalankan 64 skenario x 10 replikasi (batch mode, hasil -> Gizmo_64Skenario_10rep.dat)
call "%~dp0Jalankan_JaamSim.bat" "%~dp0Gizmo_64Skenario_10rep.cfg" -b
