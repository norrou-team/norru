@echo off
echo === Demarrage LiveKit Server ===
cd C:\livekit
if not exist livekit-server.exe (
    echo ERREUR: livekit-server.exe non trouve!
    echo Executez d'abord: powershell -ExecutionPolicy Bypass -File download_livekit.ps1
    pause
    exit /b 1
)

echo Demarrage du serveur sur port 7880...
livekit-server.exe --config livekit.yaml
pause
