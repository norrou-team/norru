@echo off
chcp 65001 >nul
color 0A
title 🚀 Kimrah Smart Search Engine API

echo.
echo ================================================
echo  🚀 KIMRAH SMART SEARCH ENGINE
echo ================================================
echo  Version: 1.0.0
echo  Port: 8000
echo  Mode: Development
echo ================================================
echo.

REM Vérifier si Python est installé
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ ERREUR: Python n'est pas installé ou pas dans PATH
    echo.
    echo 📥 Téléchargez Python sur: https://www.python.org/downloads/
    echo.
    pause
    exit /b 1
)

echo ✅ Python détecté: 
python --version
echo.

REM Aller dans le répertoire du projet
cd /d "%~dp0"

REM Vérifier si les dépendances sont installées
echo 🔍 Vérification des dépendances...
python -c "import fastapi, uvicorn, mysql.connector, sentence_transformers" 2>nul
if %errorlevel% neq 0 (
    echo.
    echo ⚠️  Certaines dépendances sont manquantes
    echo 📦 Installation automatique des packages...
    echo.
    pip install fastapi uvicorn mysql-connector-python sentence-transformers scikit-learn pillow numpy
    
    if %errorlevel% neq 0 (
        echo.
        echo ❌ Erreur lors de l'installation des dépendances
        echo.
        pause
        exit /b 1
    )
    echo.
    echo ✅ Dépendances installées avec succès
    echo.
)

echo ✅ Toutes les dépendances sont présentes
echo.

REM Vérifier si le fichier API existe
if not exist "api_search_engine.py" (
    echo ❌ ERREUR: Le fichier api_search_engine.py n'existe pas
    echo.
    pause
    exit /b 1
)

echo ✅ Fichier API trouvé
echo.

REM Démarrer l'API
echo ================================================
echo  🎯 Démarrage du serveur API...
echo ================================================
echo.
echo  📍 URL locale: http://localhost:8000
echo  📚 Documentation: http://localhost:8000/docs
echo  🔧 Admin: http://localhost:8000/redoc
echo.
echo  💡 Appuyez sur Ctrl+C pour arrêter le serveur
echo.
echo ================================================
echo.

python -m uvicorn api_search_engine:app --reload --host 0.0.0.0 --port 8000

REM Si le serveur s'arrête
echo.
echo ================================================
echo  ⚠️  Le serveur s'est arrêté
echo ================================================
echo.
pause
