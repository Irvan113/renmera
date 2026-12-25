@echo off
set "PATH=C:\Users\Irvan\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe;C:\Program Files\nodejs;%PATH%"
cd /d "%~dp0"
echo =======================================================
echo    CINEMAGEAR STUDIO RENTAL - LARAVEL + INERTIA VUE
echo =======================================================
echo    Katalog Publik : http://127.0.0.1:8000
echo    Superadmin     : http://127.0.0.1:8000/admin/login
echo =======================================================
rem Cadangan harian dan pengecilan foto lama. Bila gagal, server tetap menyala.
php artisan cadangan:buat --harian
php -d extension=gd -d display_startup_errors=0 artisan foto:kecilkan
php artisan serve --host=127.0.0.1 --port=8000
pause
