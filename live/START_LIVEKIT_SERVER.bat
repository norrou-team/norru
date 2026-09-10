@echo off
REM Script pour démarrer LiveKit Server avec Docker
REM Usage: Double-cliquer pour démarrer

setlocal enabledelayedexpansion

echo.
echo ========================================
echo   LiveKit Server Launcher (Docker)
echo ========================================
echo.

REM Vérifier si Docker est installé
docker --version >nul 2>&1
if errorlevel 1 (
    echo ❌ Docker n'est pas installé ou n'est pas dans le PATH
    echo.
    echo Téléchargez Docker Desktop: https://www.docker.com/products/docker-desktop
    echo.
    pause
    exit /b 1
)

echo ✅ Docker trouvé: 
docker --version

REM Vérifier si le container est déjà en cours d'exécution
docker ps | findstr livekit-server >nul 2>&1
if !errorlevel! equ 0 (
    echo.
    echo ⚠️  LiveKit Server est déjà en cours d'exécution
    echo.
    echo Options:
    echo  1. Arrêter et redémarrer le serveur
    echo  2. Afficher les logs
    echo  3. Quitter
    echo.
    set /p choice="Choisir (1/2/3): "
    
    if "!choice!"=="1" (
        echo.
        echo ⏹️  Arrêt du serveur...
        docker stop livekit-server
        docker rm livekit-server
        echo ✅ Serveur arrêté
    ) else if "!choice!"=="2" (
        echo.
        echo 📋 Affichage des logs (Ctrl+C pour quitter):
        docker logs -f livekit-server
        exit /b 0
    ) else (
        exit /b 0
    )
)

echo.
echo 🚀 Démarrage de LiveKit Server...
echo.
echo    Ports configurés:
echo    - 7880 (WebSocket)
echo    - 7881 (HTTP)
echo    - 7882 (Metrics)
echo.
echo    Accéder à: ws://localhost:7880
echo.

docker run --rm -d ^
  -p 7880:7880 ^
  -p 7881:7881 ^
  -p 7882:7882 ^
  --name livekit-server ^
  livekit/livekit-server --dev

if errorlevel 1 (
    echo.
    echo ❌ Erreur au démarrage du serveur
    pause
    exit /b 1
)

echo.
echo ✅ Serveur démarré avec succès!
echo.

timeout /t 2 >nul

echo.
echo 📊 Vérification de l'état...
docker ps | findstr livekit-server

echo.
echo 📋 Logs du serveur (Ctrl+C pour quitter):
echo.
docker logs -f livekit-server
