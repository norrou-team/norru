@echo off
echo ==========================================
echo RELANCER L'API DE RECHERCHE
echo ==========================================
echo.

cd /d "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH"

echo 1. Arret des processus Python existants...
taskkill /F /IM python.exe 2>nul
timeout /t 2 /nobreak >nul

echo.
echo 2. Demarrage de search_api.py...
echo.
start "API Recherche Python" cmd /k "python search_api.py"

echo.
echo ==========================================
echo API LANCEE !
echo ==========================================
echo.
echo Ouvrez votre navigateur et testez:
echo   - http://localhost:8000/
echo   - http://localhost:8000/docs
echo.
echo Pour verifier l'autocomplete:
echo   - Ouvrez index.php
echo   - Tapez dans la barre de recherche
echo.
pause
