# ============================================
# Démarrage du serveur FastAPI - KIMRAH
# ============================================

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Démarrage du serveur FastAPI - KIMRAH" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

$scriptPath = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptPath

Write-Host "📁 Dossier: $scriptPath" -ForegroundColor Yellow
Write-Host "📋 Copie du fichier analyse-product.py..." -ForegroundColor Yellow

Copy-Item "boutique\admin_fin\analyse-product.py" "analyse-product.py" -Force
Write-Host "✅ OK" -ForegroundColor Green

Write-Host ""
Write-Host "🚀 Démarrage du serveur sur http://127.0.0.1:8000" -ForegroundColor Green
Write-Host "📖 Documentation API: http://127.0.0.1:8000/docs" -ForegroundColor Green
Write-Host "💚 Health Check: http://127.0.0.1:8000/health" -ForegroundColor Green
Write-Host ""
Write-Host "Appuyez sur Ctrl+C pour arrêter le serveur" -ForegroundColor Yellow
Write-Host ""

python -m uvicorn analyse-product:app --reload --host 127.0.0.1 --port 8000
