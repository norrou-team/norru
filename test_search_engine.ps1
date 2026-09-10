# ========================================
# Test Automatique - Kimrah Smart Search
# ========================================

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host " TEST KIMRAH SMART SEARCH ENGINE" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$projectPath = $PSScriptRoot
$apiUrl = "http://localhost:8000"
$testKeywords = @("téléphone", "ordinateur", "robe", "chaussure")

# Fonction de test de connexion API
function Test-ApiConnection {
    Write-Host "Test de connexion à l'API..." -ForegroundColor Yellow
    
    try {
        $body = @{
            keyword = ""
            limit = 1
        } | ConvertTo-Json
        
        $response = Invoke-RestMethod -Uri "$apiUrl/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 5
        
        Write-Host "  API accessible" -ForegroundColor Green
        Write-Host "  Moteur: $($response.engine)" -ForegroundColor Green
        Write-Host "  Mode: $($response.mode)" -ForegroundColor Green
        return $true
    }
    catch {
        Write-Host "  API non accessible" -ForegroundColor Red
        Write-Host "  Erreur: $($_.Exception.Message)" -ForegroundColor Red
        return $false
    }
}

# Fonction de test de recherche
function Test-Search {
    param([string]$keyword)
    
    Write-Host ""
    Write-Host "Test recherche: '$keyword'" -ForegroundColor Yellow
    
    try {
        $body = @{
            keyword = $keyword
            limit = 5
        } | ConvertTo-Json
        
        $startTime = Get-Date
        $response = Invoke-RestMethod -Uri "$apiUrl/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 10
        $endTime = Get-Date
        
        $duration = ($endTime - $startTime).TotalMilliseconds
        
        Write-Host "  Temps de réponse: $([math]::Round($duration, 0))ms" -ForegroundColor Green
        Write-Host "  Résultats: $($response.products.Count) produits" -ForegroundColor Green
        
        if ($response.products.Count -gt 0) {
            Write-Host "  Top 3:" -ForegroundColor Cyan
            for ($i = 0; $i -lt [Math]::Min(3, $response.products.Count); $i++) {
                $product = $response.products[$i]
                Write-Host "    $($i+1). $($product.p_name) (Score: $($product.score))" -ForegroundColor White
            }
        }
        
        return @{
            success = $true
            duration = $duration
            count = $response.products.Count
        }
    }
    catch {
        Write-Host "  Erreur: $($_.Exception.Message)" -ForegroundColor Red
        return @{
            success = $false
            duration = 0
            count = 0
        }
    }
}

# Fonction de test de la base de données
function Test-Database {
    Write-Host ""
    Write-Host "Test de la base de données..." -ForegroundColor Yellow
    
    $mysqlPath = "C:\xampp\mysql\bin\mysql.exe"
    
    if (-not (Test-Path $mysqlPath)) {
        Write-Host "  MySQL non trouvé" -ForegroundColor Red
        return $false
    }
    
    try {
        # Tester les tables
        $tables = @(
            "tbl_search_dictionary",
            "tbl_product_attributes",
            "tbl_product_vectors"
        )
        
        foreach ($table in $tables) {
            $query = "SELECT COUNT(*) as count FROM $table"
            $result = & $mysqlPath -u root kimrah -e $query --batch --skip-column-names 2>$null
            
            if ($result) {
                Write-Host "  $table : $result lignes" -ForegroundColor Green
            } else {
                Write-Host "  $table : NON TROUVÉ" -ForegroundColor Red
            }
        }
        
        return $true
    }
    catch {
        Write-Host "  Erreur base de données: $($_.Exception.Message)" -ForegroundColor Red
        return $false
    }
}

# ========================================
# EXÉCUTION DES TESTS
# ========================================

Write-Host "1. Test de l'API" -ForegroundColor Cyan
Write-Host "-----------------------------------"

$apiOk = Test-ApiConnection

if (-not $apiOk) {
    Write-Host ""
    Write-Host "ATTENTION: L'API n'est pas démarrée!" -ForegroundColor Red
    Write-Host ""
    Write-Host "Pour démarrer l'API:" -ForegroundColor Yellow
    Write-Host "  1. Ouvrir un nouveau terminal PowerShell" -ForegroundColor White
    Write-Host "  2. Exécuter: cd $projectPath" -ForegroundColor White
    Write-Host "  3. Exécuter: python -m uvicorn search_api:app --reload" -ForegroundColor White
    Write-Host ""
    $continue = Read-Host "Continuer les tests sans l'API? (o/n)"
    if ($continue -ne "o" -and $continue -ne "O") {
        exit 1
    }
}

Write-Host ""
Write-Host "2. Test des Recherches" -ForegroundColor Cyan
Write-Host "-----------------------------------"

$results = @()

if ($apiOk) {
    foreach ($keyword in $testKeywords) {
        $result = Test-Search -keyword $keyword
        $results += $result
    }
    
    # Statistiques
    Write-Host ""
    Write-Host "3. Statistiques" -ForegroundColor Cyan
    Write-Host "-----------------------------------"
    
    $successCount = ($results | Where-Object { $_.success }).Count
    $avgDuration = ($results | Where-Object { $_.success } | Measure-Object -Property duration -Average).Average
    $totalResults = ($results | Measure-Object -Property count -Sum).Sum
    
    Write-Host "  Recherches réussies: $successCount / $($results.Count)" -ForegroundColor Green
    Write-Host "  Temps moyen: $([math]::Round($avgDuration, 0))ms" -ForegroundColor Green
    Write-Host "  Total résultats: $totalResults produits" -ForegroundColor Green
}

Write-Host ""
Write-Host "4. Test Base de Données" -ForegroundColor Cyan
Write-Host "-----------------------------------"

Test-Database

# ========================================
# RECOMMANDATIONS
# ========================================

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host " RECOMMANDATIONS" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

if (-not $apiOk) {
    Write-Host "❌ Démarrer l'API Python" -ForegroundColor Red
    Write-Host "   python -m uvicorn search_api:app --reload" -ForegroundColor White
} else {
    Write-Host "✅ API opérationnelle" -ForegroundColor Green
}

Write-Host ""
Write-Host "Pages de test disponibles:" -ForegroundColor Cyan
Write-Host "  • http://localhost/KIMRAH/test_api_simple.html" -ForegroundColor White
Write-Host "  • http://localhost/KIMRAH/test_smart_search.html" -ForegroundColor White
Write-Host ""
Write-Host "Documentation API:" -ForegroundColor Cyan
Write-Host "  • http://localhost:8000/docs" -ForegroundColor White
Write-Host ""

Write-Host "========================================" -ForegroundColor Green
Write-Host " TEST TERMINÉ" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Green
Write-Host ""

Read-Host "Appuyez sur Entrée pour quitter"
