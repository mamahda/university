@echo off
REM Uji sensitivitas: TTF stasiun 4 & 5 berbasis waktu kalender (10 replikasi baseline)
call "%~dp0Jalankan_JaamSim.bat" "%~dp0Gizmo_Sensitivitas_TTFKalender_10rep.cfg" -b
