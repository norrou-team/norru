# Script de test automatique de la recherche intelligente
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "🧪 TEST RECHERCHE INTELLIGENTE" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""

# Variables
$apiUrl = "http://localhost:8000"
$testUrl = "http://localhost/00/htdocs/EVANTO/KIMRAH/test_recherche.html"

# Test 1: Vérifier si XAMPP tourne
Write-Host "1️⃣ Vérification XAMPP..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "http://localhost" -TimeoutSec 2 -UseBasicParsing
    Write-Host "   ✅ XAMPP est en ligne" -ForegroundColor Green
} catch {
    Write-Host "   ❌ XAMPP n'est PAS lancé!" -ForegroundColor Red
    Write-Host "   💡 Lancez XAMPP Control Panel et démarrez Apache" -ForegroundColor Yellow
    pause
    exit
}

# Test 2: Vérifier l'API Python
Write-Host ""
Write-Host "2️⃣ Vérification API Python..." -ForegroundColor Yellow
try {
    $response = Invoke-RestMethod -Uri "$apiUrl/" -TimeoutSec 2
    Write-Host "   ✅ API Python en ligne: $($response.status)" -ForegroundColor Green
} catch {
    Write-Host "   ⚠️ API Python hors ligne" -ForegroundColor Yellow
    Write-Host "   💡 Pour démarrer l'API, ouvrez un terminal et lancez:" -ForegroundColor Cyan
    Write-Host "   python search_api.py" -ForegroundColor White
    Write-Host ""
    Write-Host "   ℹ️ Le système fonctionnera avec le fallback PHP" -ForegroundColor Cyan
}

# Test 3: Vérifier le fichier recherche_pro.php
Write-Host ""
Write-Host "3️⃣ Vérification fichiers..." -ForegroundColor Yellow
$files = @(
    "recherche_pro.php",
    "autocomplete_ai.php",
    "search_api.py",
    "test_recherche.html"
)

foreach ($file in $files) {
    if (Test-Path $file) {
        Write-Host "   ✅ $file" -ForegroundColor Green
    } else {
        Write-Host "   ❌ $file MANQUANT" -ForegroundColor Red
    }
}

# Test 4: Test de recherche
Write-Host ""
Write-Host "4️⃣ Test de recherche..." -ForegroundColor Yellow
try {
    $body = @{
        keyword = "robe"
        limit = 5
    } | ConvertTo-Json

    $response = Invoke-RestMethod -Uri "$apiUrl/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 5
    Write-Host "   ✅ Recherche API fonctionne: $($response.products.Count) résultats" -ForegroundColor Green
} catch {
    Write-Host "   ⚠️ Test API échoué (normal si API non lancée)" -ForegroundColor Yellow
}

# Test 5: Ouvrir la page de test
Write-Host ""
Write-Host "5️⃣ Ouverture de la page de test..." -ForegroundColor Yellow
Start-Process $testUrl
Write-Host "   ✅ Page ouverte dans le navigateur" -ForegroundColor Green

# Résumé
Write-Host ""
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "📊 RÉSUMÉ" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "🌐 Page de test: $testUrl" -ForegroundColor White
Write-Host ""
Write-Host "✅ Actions à effectuer dans le navigateur:" -ForegroundColor Green
Write-Host "   1. Vérifier que les 4 statuts sont verts" -ForegroundColor White
Write-Host "   2. Taper dans le champ de recherche" -ForegroundColor White
Write-Host "   3. Vérifier que l'autocomplete s'affiche" -ForegroundColor White
Write-Host "   4. Regarder la console de débogage" -ForegroundColor White
Write-Host ""
Write-Host "🔧 Si problèmes:" -ForegroundColor Yellow
Write-Host "   - Ouvrir la console navigateur (F12)" -ForegroundColor White
Write-Host "   - Regarder les messages d'erreur" -ForegroundColor White
Write-Host "   - Vérifier que jQuery UI est chargé" -ForegroundColor White
Write-Host ""
Write-Host "📖 Documentation complète: TEST_RECHERCHE.md" -ForegroundColor Cyan
Write-Host ""

# Attendre
Write-Host "Appuyez sur une touche pour fermer..." -ForegroundColor Gray
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
