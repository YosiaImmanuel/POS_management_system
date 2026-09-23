@echo off
title POS Frontend - Nuxt (port 3000)

cd /d %~dp0frontend

echo ================================================
echo   POS Frontend - http://localhost:3000
echo ================================================
echo.

npm run dev

pause
