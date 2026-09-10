# Script pour télécharger et installer LiveKit Server sur Windows
Write-Host "=== Installation LiveKit Server ===" -ForegroundColor Cyan

$livekitDir = "C:\livekit"
$downloadUrl = "https://github.com/livekit/livekit/releases/latest/download/livekit-server_windows_amd64.zip"
$zipFile = "$env:TEMP\livekit-server.zip"

# Créer le dossier
Write-Host "Création du dossier $livekitDir..." -ForegroundColor Yellow
New-Item -ItemType Directory -Force -Path $livekitDir | Out-Null

# Télécharger
Write-Host "Téléchargement de LiveKit Server..." -ForegroundColor Yellow
try {
    Invoke-WebRequest -Uri $downloadUrl -OutFile $zipFile -UseBasicParsing
    Write-Host "✓ Téléchargement terminé" -ForegroundColor Green
} catch {
    Write-Host "✗ Erreur de téléchargement: $_" -ForegroundColor Red
    Write-Host "`nTéléchargez manuellement depuis:" -ForegroundColor Yellow
    Write-Host "https://github.com/livekit/livekit/releases/latest" -ForegroundColor Cyan
    exit 1
}

# Extraire
Write-Host "Extraction des fichiers..." -ForegroundColor Yellow
Expand-Archive -Path $zipFile -DestinationPath $livekitDir -Force
Write-Host "✓ Extraction terminée" -ForegroundColor Green

# Créer le fichier de configuration
$configContent = @"
port: 7880
rtc:
  port_range_start: 50000
  port_range_end: 50100
  use_external_ip: false
keys:
  devkey: secret
log_level: info
"@

$configFile = "$livekitDir\livekit.yaml"
Set-Content -Path $configFile -Value $configContent
Write-Host "✓ Configuration créée: $configFile" -ForegroundColor Green

# Nettoyer
Remove-Item $zipFile -Force

Write-Host "`n=== Installation terminée ===" -ForegroundColor Green
Write-Host "`nPour démarrer LiveKit Server:" -ForegroundColor Cyan
Write-Host "  cd $livekitDir" -ForegroundColor White
Write-Host "  .\livekit-server.exe --config livekit.yaml" -ForegroundColor White
Write-Host "`nOu exécutez:" -ForegroundColor Cyan
Write-Host "  .\start_livekit.bat" -ForegroundColor White
