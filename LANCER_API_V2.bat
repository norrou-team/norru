@echo off
chcp 65001 > nul
title 🚀 API Search V2

echo.
echo ═══════════════════════════════════════════
echo    🔴 ARRÊT DES ANCIENS PROCESSUS PYTHON
echo ═══════════════════════════════════════════
echo.

taskkill /F /IM python.exe /T 2>nul
taskkill /F /IM pythonw.exe /T 2>nul
timeout /t 2 /nobreak >nul

echo ✅ Tous les processus Python arrêtés
echo.

echo ═══════════════════════════════════════════
echo    🚀 LANCEMENT DE L'API SEARCH V2
echo ═══════════════════════════════════════════
echo.

cd /d "%~dp0"
python api_search_v2.py

pause
