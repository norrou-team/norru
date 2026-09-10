# ============================================
# KIMRAH SMART SEARCH ENGINE - Installation Automatique
# ============================================
# Ce script installe et configure automatiquement
# tout le système de recherche intelligente
# ============================================

Write-Host ""
Write-Host "================================================" -ForegroundColor Cyan
Write-Host "  KIMRAH SMART SEARCH ENGINE" -ForegroundColor Cyan
Write-Host "  Installation Automatique" -ForegroundColor Cyan
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""

# Variables
$projectPath = $PSScriptRoot
$pythonRequired = "3.8"
$mysqlRequired = $true

# ============================================
# Fonction: Vérifier Python
# ============================================
function Test-Python {
    Write-Host "Verification de Python..." -ForegroundColor Yellow
    
    try {
        $pythonVersion = python --version 2>&1
        Write-Host "  Python detecte: $pythonVersion" -ForegroundColor Green
        return $true
    }
    catch {
        Write-Host "  Python n'est pas installe!" -ForegroundColor Red
        Write-Host "  Telechargez Python sur: https://www.python.org/downloads/" -ForegroundColor Yellow
        return $false
    }
}

# ============================================
# Fonction: Vérifier MySQL
# ============================================
function Test-MySQL {
    Write-Host "Verification de MySQL..." -ForegroundColor Yellow
    
    try {
        $mysqlProcess = Get-Process mysqld -ErrorAction SilentlyContinue
        if ($mysqlProcess) {
            Write-Host "  MySQL est actif" -ForegroundColor Green
            return $true
        }
        else {
            Write-Host "  MySQL n'est pas demarre!" -ForegroundColor Red
            Write-Host "  Demarrez MySQL dans XAMPP Control Panel" -ForegroundColor Yellow
            return $false
        }
    }
    catch {
        Write-Host "  Erreur lors de la verification MySQL" -ForegroundColor Red
        return $false
    }
}

# ============================================
# Fonction: Installer les dépendances Python
# ============================================
function Install-PythonDependencies {
    Write-Host ""
    Write-Host "Installation des dependances Python..." -ForegroundColor Yellow
    
    if (Test-Path "$projectPath\requirements.txt") {
        Write-Host "  Fichier requirements.txt trouve" -ForegroundColor Green
        
        Write-Host "  Installation en cours (cela peut prendre quelques minutes)..." -ForegroundColor Cyan
        pip install -r "$projectPath\requirements.txt" --quiet
        
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  Dependances installees avec succes!" -ForegroundColor Green
            return $true
        }
        else {
            Write-Host "  Erreur lors de l'installation des dependances" -ForegroundColor Red
            return $false
        }
    }
    else {
        Write-Host "  Fichier requirements.txt non trouve!" -ForegroundColor Red
        return $false
    }
}

# ============================================
# Fonction: Créer la base de données
# ============================================
function Initialize-Database {
    Write-Host ""
    Write-Host "Creation des tables de base de donnees..." -ForegroundColor Yellow
    
    if (Test-Path "$projectPath\setup_search_tables.sql") {
        Write-Host "  Fichier SQL trouve" -ForegroundColor Green
        
        Write-Host "  Execution du script SQL..." -ForegroundColor Cyan
        
        # Utiliser mysql.exe de XAMPP
        $mysqlPath = "C:\xampp\mysql\bin\mysql.exe"
        
        if (Test-Path $mysqlPath) {
            & $mysqlPath -u root kimrah -e "source $projectPath\setup_search_tables.sql" 2>$null
            
            if ($LASTEXITCODE -eq 0) {
                Write-Host "  Tables creees avec succes!" -ForegroundColor Green
                return $true
            }
            else {
                Write-Host "  Erreur lors de la creation des tables" -ForegroundColor Red
                Write-Host "  Vous pouvez les creer manuellement via phpMyAdmin" -ForegroundColor Yellow
                return $false
            }
        }
        else {
            Write-Host "  mysql.exe non trouve dans XAMPP" -ForegroundColor Red
            Write-Host "  Veuillez creer les tables manuellement via phpMyAdmin" -ForegroundColor Yellow
            return $false
        }
    }
    else {
        Write-Host "  Fichier setup_search_tables.sql non trouve!" -ForegroundColor Red
        return $false
    }
}

# ============================================
# Fonction: Générer les vecteurs de produits
# ============================================
function Generate-ProductVectors {
    Write-Host ""
    $response = Read-Host "Voulez-vous generer les vecteurs pour les produits existants? (o/n)"
    
    if ($response -eq "o" -or $response -eq "O") {
        Write-Host "Generation des vecteurs..." -ForegroundColor Yellow
        Write-Host "  Cela peut prendre plusieurs minutes selon le nombre de produits" -ForegroundColor Cyan
        
        python "$projectPath\generate_product_vectors.py" --limit 100
        
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  Vecteurs generes avec succes!" -ForegroundColor Green
            return $true
        }
        else {
            Write-Host "  Erreur lors de la generation des vecteurs" -ForegroundColor Red
            return $false
        }
    }
    else {
        Write-Host "  Generation des vecteurs ignoree" -ForegroundColor Yellow
        Write-Host "  Vous pouvez les generer plus tard avec: python generate_product_vectors.py" -ForegroundColor Cyan
        return $true
    }
}

# ============================================
# Fonction: Tester l'API
# ============================================
function Test-API {
    Write-Host ""
    Write-Host "Test de l'API..." -ForegroundColor Yellow
    
    # Démarrer l'API en arrière-plan
    Write-Host "  Demarrage de l'API..." -ForegroundColor Cyan
    $apiJob = Start-Job -ScriptBlock {
        Set-Location $using:projectPath
        python -m uvicorn api_search_engine:app --host 127.0.0.1 --port 8000
    }
    
    # Attendre que l'API démarre
    Start-Sleep -Seconds 5
    
    # Tester l'API
    try {
        $response = Invoke-WebRequest -Uri "http://localhost:8000" -TimeoutSec 5 -UseBasicParsing
        Write-Host "  API demarre avec succes!" -ForegroundColor Green
        
        # Arrêter l'API
        Stop-Job $apiJob
        Remove-Job $apiJob
        
        return $true
    }
    catch {
        Write-Host "  Impossible de contacter l'API" -ForegroundColor Red
        Stop-Job $apiJob -ErrorAction SilentlyContinue
        Remove-Job $apiJob -ErrorAction SilentlyContinue
        return $false
    }
}

# ============================================
# Fonction: Afficher les instructions finales
# ============================================
function Show-FinalInstructions {
    Write-Host ""
    Write-Host "================================================" -ForegroundColor Green
    Write-Host "  INSTALLATION TERMINEE!" -ForegroundColor Green
    Write-Host "================================================" -ForegroundColor Green
    Write-Host ""
    Write-Host "Pour demarrer l'API:" -ForegroundColor Cyan
    Write-Host "  1. Double-cliquez sur start_api.bat" -ForegroundColor White
    Write-Host "  OU executez: python -m uvicorn api_search_engine:app --reload" -ForegroundColor White
    Write-Host ""
    Write-Host "Pour tester:" -ForegroundColor Cyan
    Write-Host "  1. Demarrez l'API" -ForegroundColor White
    Write-Host "  2. Ouvrez: http://localhost/KIMRAH/test_smart_search.html" -ForegroundColor White
    Write-Host ""
    Write-Host "Documentation:" -ForegroundColor Cyan
    Write-Host "  - Guide rapide: QUICK_START.md" -ForegroundColor White
    Write-Host "  - Guide complet: README_SEARCH_ENGINE.md" -ForegroundColor White
    Write-Host "  - API Docs: http://localhost:8000/docs" -ForegroundColor White
    Write-Host ""
    Write-Host "Fichiers importants:" -ForegroundColor Cyan
    Write-Host "  - API: api_search_engine.py" -ForegroundColor White
    Write-Host "  - JS: js/smart-search.js" -ForegroundColor White
    Write-Host "  - CSS: css/smart-search.css" -ForegroundColor White
    Write-Host "  - Test: test_smart_search.html" -ForegroundColor White
    Write-Host ""
    Write-Host "================================================" -ForegroundColor Green
}

# ============================================
# SCRIPT PRINCIPAL
# ============================================

try {
    # Vérifications
    $pythonOk = Test-Python
    if (-not $pythonOk) {
        Write-Host ""
        Write-Host "Installation impossible sans Python!" -ForegroundColor Red
        Read-Host "Appuyez sur Entree pour quitter"
        exit 1
    }
    
    $mysqlOk = Test-MySQL
    if (-not $mysqlOk) {
        Write-Host ""
        $continue = Read-Host "Continuer sans MySQL? (o/n)"
        if ($continue -ne "o" -and $continue -ne "O") {
            exit 1
        }
    }
    
    # Installation
    Write-Host ""
    Write-Host "================================================" -ForegroundColor Cyan
    Write-Host "  DEBUT DE L'INSTALLATION" -ForegroundColor Cyan
    Write-Host "================================================" -ForegroundColor Cyan
    
    # Étape 1: Dépendances Python
    $depOk = Install-PythonDependencies
    if (-not $depOk) {
        Write-Host ""
        Write-Host "Erreur lors de l'installation des dependances" -ForegroundColor Red
        Read-Host "Appuyez sur Entree pour quitter"
        exit 1
    }
    
    # Étape 2: Base de données
    if ($mysqlOk) {
        Initialize-Database
    }
    
    # Étape 3: Vecteurs (optionnel)
    if ($mysqlOk) {
        Generate-ProductVectors
    }
    
    # Étape 4: Test API
    # Test-API
    
    # Instructions finales
    Show-FinalInstructions
    
    Write-Host ""
    Read-Host "Appuyez sur Entree pour quitter"
}
catch {
    Write-Host ""
    Write-Host "================================================" -ForegroundColor Red
    Write-Host "  ERREUR FATALE" -ForegroundColor Red
    Write-Host "================================================" -ForegroundColor Red
    Write-Host $_.Exception.Message -ForegroundColor Red
    Write-Host ""
    Read-Host "Appuyez sur Entree pour quitter"
    exit 1
}
