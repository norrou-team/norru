# Script de diagnostic complet
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "🔧 DIAGNOSTIC RECHERCHE" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""

# Test 1: XAMPP
Write-Host "1️⃣ Vérification XAMPP..." -ForegroundColor Yellow
try {
    $null = Invoke-WebRequest -Uri "http://localhost" -TimeoutSec 2 -UseBasicParsing
    Write-Host "   ✅ XAMPP actif" -ForegroundColor Green
} catch {
    Write-Host "   ❌ XAMPP non actif - Lancez Apache!" -ForegroundColor Red
    pause
    exit
}

# Test 2: API Python
Write-Host ""
Write-Host "2️⃣ Vérification API Python..." -ForegroundColor Yellow
$apiRunning = $false
try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/" -TimeoutSec 2
    Write-Host "   ✅ API Python active" -ForegroundColor Green
    Write-Host "   Status: $($response.status)" -ForegroundColor Gray
    $apiRunning = $true
} catch {
    Write-Host "   ❌ API Python inactive" -ForegroundColor Red
    Write-Host ""
    $choice = Read-Host "   Voulez-vous lancer l'API maintenant? (O/N)"
    if ($choice -eq 'O' -or $choice -eq 'o') {
        Write-Host "   🚀 Lancement de search_api.py..." -ForegroundColor Yellow
        Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; python search_api.py"
        Write-Host "   ⏳ Attente 5 secondes..." -ForegroundColor Yellow
        Start-Sleep -Seconds 5
        
        try {
            $null = Invoke-RestMethod -Uri "http://localhost:8000/" -TimeoutSec 2
            Write-Host "   ✅ API lancée avec succès" -ForegroundColor Green
            $apiRunning = $true
        } catch {
            Write-Host "   ❌ Échec du lancement" -ForegroundColor Red
        }
    }
}

# Test 3: Test de recherche
if ($apiRunning) {
    Write-Host ""
    Write-Host "3️⃣ Test de recherche..." -ForegroundColor Yellow
    try {
        $body = @{
            keyword = "test"
            limit = 3
        } | ConvertTo-Json

        $response = Invoke-RestMethod -Uri "http://localhost:8000/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 5
        Write-Host "   ✅ Recherche fonctionne" -ForegroundColor Green
        Write-Host "   Produits: $($response.products.Count)" -ForegroundColor Gray
        Write-Host "   Mode: $($response.mode)" -ForegroundColor Gray
    } catch {
        Write-Host "   ❌ Erreur recherche: $_" -ForegroundColor Red
    }
}

# Test 4: Fichiers
Write-Host ""
Write-Host "4️⃣ Vérification fichiers..." -ForegroundColor Yellow
$files = @(
    "recherche_pro.php",
    "search_api.py",
    "test_debug.html"
)

foreach ($file in $files) {
    if (Test-Path $file) {
        Write-Host "   ✅ $file" -ForegroundColor Green
    } else {
        Write-Host "   ❌ $file manquant" -ForegroundColor Red
    }
}

# Ouverture pages de test
Write-Host ""
Write-Host "5️⃣ Ouverture pages de test..." -ForegroundColor Yellow

$testUrl = "http://localhost/00/htdocs/EVANTO/KIMRAH/test_debug.html"
Write-Host "   🌐 Ouverture: $testUrl" -ForegroundColor Gray
Start-Process $testUrl

Start-Sleep -Seconds 2

$indexUrl = "http://localhost/00/htdocs/EVANTO/KIMRAH/index.php"
Write-Host "   🌐 Ouverture: $indexUrl" -ForegroundColor Gray
Start-Process $indexUrl

# Instructions finales
Write-Host ""
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "📋 INSTRUCTIONS" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "🔍 DANS LA PAGE DE TEST (test_debug.html):" -ForegroundColor Yellow
Write-Host "   1. Vérifiez que tout est vert dans 'Vérifications'" -ForegroundColor White
Write-Host "   2. Cliquez sur 'Tester l'API'" -ForegroundColor White
Write-Host "   3. Tapez dans le champ de recherche" -ForegroundColor White
Write-Host "   4. L'autocomplete doit apparaître" -ForegroundColor White
Write-Host ""

Write-Host "🔍 DANS VOTRE PAGE (index.php):" -ForegroundColor Yellow
Write-Host "   1. Ouvrez la console (F12)" -ForegroundColor White
Write-Host "   2. Cherchez ces messages:" -ForegroundColor White
Write-Host "      ✅ jQuery UI: ✅" -ForegroundColor Gray
Write-Host "      ✅ search_api.py est EN LIGNE" -ForegroundColor Gray
Write-Host "      ✅ Toutes les fonctionnalités initialisées" -ForegroundColor Gray
Write-Host "   3. Tapez dans la barre de recherche" -ForegroundColor White
Write-Host "   4. Vérifiez les logs:" -ForegroundColor White
Write-Host "      🔍 Autocomplete démarré pour: 'votre texte'" -ForegroundColor Gray
Write-Host "      ✅ API Python a retourné X produits" -ForegroundColor Gray
Write-Host ""

Write-Host "❌ SI L'AUTOCOMPLETE NE MARCHE TOUJOURS PAS:" -ForegroundColor Red
Write-Host "   1. Dans la console, tapez:" -ForegroundColor White
Write-Host "      console.log(typeof `$.fn.autocomplete)" -ForegroundColor Gray
Write-Host "      → Doit afficher 'function'" -ForegroundColor Gray
Write-Host ""
Write-Host "   2. Vérifiez les erreurs dans la console" -ForegroundColor White
Write-Host "   3. Faites Ctrl+Shift+R pour vider le cache" -ForegroundColor White
Write-Host "   4. Vérifiez que jQuery UI est bien chargé:" -ForegroundColor White
Write-Host "      https://code.jquery.com/ui/1.12.1/jquery-ui.min.js" -ForegroundColor Gray
Write-Host ""

Write-Host "🎤 POUR LE BOUTON VOCAL:" -ForegroundColor Yellow
Write-Host "   - Fonctionne seulement dans Chrome/Edge" -ForegroundColor White
Write-Host "   - Le navigateur doit être en HTTPS ou localhost" -ForegroundColor White
Write-Host "   - Vous devez autoriser le micro" -ForegroundColor White
Write-Host ""

Write-Host "📸 POUR LE BOUTON IMAGE:" -ForegroundColor Yellow
Write-Host "   - Cliquez dessus pour voir le menu" -ForegroundColor White
Write-Host "   - Choisissez 'Télécharger' ou 'Prendre une photo'" -ForegroundColor White
Write-Host "   - Vérifiez la console pour les logs" -ForegroundColor White
Write-Host ""

Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Appuyez sur une touche pour fermer..." -ForegroundColor Gray
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
