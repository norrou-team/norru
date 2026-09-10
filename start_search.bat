@echo off
REM ===========================================
REM SCRIPT DE DEMARRAGE RAPIDE
REM Recherche Intelligente AI - Kimrah
REM ===========================================

echo.
echo ========================================
echo  RECHERCHE INTELLIGENTE AI - KIMRAH
echo ========================================
echo.

REM Vérifier si Python est installé
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERREUR] Python n'est pas installé ou pas dans PATH
    echo Télécharger : https://www.python.org/downloads/
    pause
    exit /b 1
)

REM Vérifier si l'API est déjà lancée
netstat -ano | findstr :8000 >nul 2>&1
if %errorlevel% equ 0 (
    echo [INFO] L'API semble déjà lancée sur le port 8000
    echo.
    choice /C ON /M "Voulez-vous continuer quand même"
    if errorlevel 2 goto :launch
    if errorlevel 1 goto :open_browser
)

:launch
echo [1/3] Vérification des dépendances...
python -c "import fastapi, transformers, sentence_transformers" 2>nul
if %errorlevel% neq 0 (
    echo [ATTENTION] Certaines dépendances manquent
    echo Installation automatique...
    pip install fastapi uvicorn transformers sentence-transformers torch pillow scikit-learn pymysql tqdm
)

echo [2/3] Lancement de l'API...
echo.
echo ============================================================
echo  API DEMARREE
echo  URL: http://127.0.0.1:8000
echo  Docs: http://127.0.0.1:8000/docs
echo ============================================================
echo.
echo [3/3] Ouverture du frontend dans 5 secondes...
timeout /t 5 >nul

:open_browser
start http://localhost/KIMRAH/search_ai.php

echo.
echo ============================================================
echo  FRONTEND OUVERT
echo  Si vous ne voyez rien, vérifiez que XAMPP est lancé
echo ============================================================
echo.

REM Lancer l'API en arrière-plan
start "Kimrah API" python api_search_v2.py

echo.
echo [SUCCES] Tout est lancé !
echo.
echo Pour arrêter l'API : Fermez la fenêtre "Kimrah API"
echo.
pause
