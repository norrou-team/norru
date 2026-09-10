@echo off
echo ========================================
echo ARRÊT COMPLET ET RELANCE DE L'API
echo ========================================
echo.

cd /d "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH"

echo [1/4] Arrêt de TOUS les processus Python...
taskkill /F /IM python.exe /T 2>nul
taskkill /F /IM pythonw.exe /T 2>nul

echo.
echo [2/4] Attente de 3 secondes...
timeout /t 3 /nobreak >nul

echo.
echo [3/4] Vérification que le port 8000 est libre...
netstat -ano | findstr :8000
if %ERRORLEVEL% EQU 0 (
    echo ATTENTION: Le port 8000 est encore utilisé !
    echo Essai de libération...
    for /f "tokens=5" %%a in ('netstat -ano ^| findstr :8000') do (
        taskkill /F /PID %%a 2>nul
    )
    timeout /t 2 /nobreak >nul
)

echo.
echo [4/4] Démarrage de l'API avec le NOUVEAU code...
echo.
echo ========================================
start "API Search Python - NOUVEAU" cmd /k "python search_api.py"

echo.
echo ✅ API lancée dans une nouvelle fenêtre !
echo.
echo Attendez 5 secondes que l'API démarre...
timeout /t 5 /nobreak >nul

echo.
echo Test de l'API...
curl -s http://localhost:8000/ | findstr "status"
if %ERRORLEVEL% EQU 0 (
    echo.
    echo ✅ API répond correctement !
    echo.
    echo Maintenant :
    echo 1. Ouvrez diagnostic_complet.html
    echo 2. Cliquez "Retester l'API"
    echo 3. Tapez dans le champ de test
) else (
    echo.
    echo ⚠️ L'API ne répond pas encore. Attendez quelques secondes de plus.
)

echo.
pause
