# NOURU AI Services - installation Windows (PowerShell)
# Usage :
#   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
#   .\install.ps1

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

Write-Host "==> 1) Création venv Python (.venv)" -ForegroundColor Cyan
if (-not (Test-Path ".\.venv")) {
    python -m venv .venv
}
.\.venv\Scripts\Activate.ps1

Write-Host "==> 2) Mise à jour pip / wheel" -ForegroundColor Cyan
python -m pip install --upgrade pip wheel setuptools

Write-Host "==> 3) Installation torch CPU" -ForegroundColor Cyan
pip install torch torchvision --index-url https://download.pytorch.org/whl/cpu

Write-Host "==> 4) Installation dépendances projet" -ForegroundColor Cyan
pip install -r requirements.txt

Write-Host "==> 5) Vérification import" -ForegroundColor Cyan
python -c "from ai_services import config; print('Model =', config.MODEL_NAME, '- DB =', config.DB_NAME)"

Write-Host ""
Write-Host "Installation terminée." -ForegroundColor Green
Write-Host "Étapes suivantes :"
Write-Host "  1. Importer schema.sql :  mysql -u root kimrah < schema.sql"
Write-Host "  2. Copier .env.example en .env (et ajuster)"
Write-Host "  3. Lancer l'API     :  python -m ai_services.api_server"
Write-Host "  4. Lancer le worker :  python -m ai_services.worker"
