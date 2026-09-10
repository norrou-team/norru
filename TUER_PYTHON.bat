@echo off
title ARRÊT FORCÉ DE PYTHON
color 0C
echo.
echo ═══════════════════════════════════════════════
echo    ⚠️  ARRÊT DE TOUS LES PROCESSUS PYTHON
echo ═══════════════════════════════════════════════
echo.
echo Fermeture en cours...
echo.

taskkill /F /IM python.exe /T 2>nul
taskkill /F /IM pythonw.exe /T 2>nul
taskkill /F /IM py.exe /T 2>nul

timeout /t 2 /nobreak >nul

echo.
echo ✅ TERMINÉ !
echo.
echo ═══════════════════════════════════════════════
echo    Maintenant lancez: LANCER_API_V2.bat
echo ═══════════════════════════════════════════════
echo.
pause
