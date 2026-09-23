@echo off
title POS Backend - Laravel (port 8001)

cd /d %~dp0backend

echo ================================================
echo   POS Backend - http://127.0.0.1:8001
echo   PHP: Laragon 8.3.16
echo ================================================
echo.

C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe artisan serve --host=127.0.0.1 --port=8001

pause
