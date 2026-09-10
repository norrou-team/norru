@echo off
echo ========================================
echo FORCER L'ARRÊT COMPLET DE PYTHON
echo ========================================
echo.

echo Arrêt de TOUS les processus Python...
taskkill /F /IM python.exe /T
taskkill /F /IM pythonw.exe /T
taskkill /F /IM py.exe /T

echo.
echo Attente 3 secondes...
timeout /t 3 /nobreak

echo.
echo Vérification qu'il ne reste aucun processus Python...
tasklist | findstr /I "python"
if %ERRORLEVEL% EQU 0 (
    echo.
    echo ATTENTION: Des processus Python persistent !
    echo Arrêt forcé par PID...
    for /f "tokens=2" %%a in ('tasklist ^| findstr /I "python"') do taskkill /F /PID %%a
)

echo.
echo ========================================
echo Python complètement arrêté !
echo.
echo MAINTENANT :
echo 1. Ouvrez un nouveau terminal PowerShell
echo 2. Tapez : cd c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH
echo 3. Tapez : python search_api.py
echo 4. Attendez voir "Application startup complete"
echo 5. Testez dans diagnostic_complet.html
echo ========================================
echo.
pause
