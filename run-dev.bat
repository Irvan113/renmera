@echo off
set "PATH=C:\Users\Irvan\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe;C:\Program Files\nodejs;%PATH%"
cd /d "%~dp0"
echo =======================================================
echo    CINEMAGEAR STUDIO RENTAL - DEV MODE (HMR)
echo =======================================================
echo    Starting Laravel Server on http://localhost:8000 ...
start "Laravel Server" php artisan serve --host=127.0.0.1 --port=8000
echo    Starting Vite Dev Server ...
npm run dev
pause
