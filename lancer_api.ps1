# Script de démarrage et test pour search_api.py
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "🚀 TEST search_api.py" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""

$apiFile = "search_api.py"

# Vérifier que le fichier existe
if (-not (Test-Path $apiFile)) {
    Write-Host "❌ $apiFile n'existe pas!" -ForegroundColor Red
    Write-Host ""
    pause
    exit
}

Write-Host "✅ Fichier $apiFile trouvé" -ForegroundColor Green
Write-Host ""

# Démarrer l'API en arrière-plan
Write-Host "🚀 Démarrage de l'API Python..." -ForegroundColor Yellow
Write-Host "   Commande: python search_api.py" -ForegroundColor Gray
Write-Host ""

Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; Write-Host '🐍 Serveur Python search_api.py' -ForegroundColor Green; python search_api.py"

# Attendre que le serveur démarre
Write-Host "⏳ Attente du démarrage (5 secondes)..." -ForegroundColor Yellow
Start-Sleep -Seconds 5

# Test 1: Endpoint racine
Write-Host ""
Write-Host "1️⃣ Test endpoint racine (GET /)..." -ForegroundColor Yellow
try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/" -TimeoutSec 3
    Write-Host "   ✅ API répond: $($response.status)" -ForegroundColor Green
    if ($response.version) {
        Write-Host "   Version: $($response.version)" -ForegroundColor Gray
    }
} catch {
    Write-Host "   ❌ Erreur: $_" -ForegroundColor Red
    Write-Host ""
    Write-Host "💡 Vérifiez les erreurs dans le terminal Python" -ForegroundColor Yellow
}

# Test 2: Endpoint de recherche
Write-Host ""
Write-Host "2️⃣ Test recherche (POST /search)..." -ForegroundColor Yellow
try {
    $body = @{
        keyword = "robe"
        limit = 5
    } | ConvertTo-Json

    $response = Invoke-RestMethod -Uri "http://localhost:8000/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 10
    
    if ($response.products) {
        Write-Host "   ✅ Recherche réussie: $($response.products.Count) produits" -ForegroundColor Green
        Write-Host "   Moteur: $($response.engine)" -ForegroundColor Gray
        Write-Host "   Mode: $($response.mode)" -ForegroundColor Gray
        
        if ($response.products.Count -gt 0) {
            Write-Host ""
            Write-Host "   📦 Premier produit:" -ForegroundColor Cyan
            $first = $response.products[0]
            Write-Host "      Nom: $($first.p_name)" -ForegroundColor White
            Write-Host "      Prix: $($first.p_current_price) FCFA" -ForegroundColor White
            if ($first.score) {
                Write-Host "      Score: $($first.score)" -ForegroundColor White
            }
        }
    } else {
        Write-Host "   ⚠️ Aucun produit retourné" -ForegroundColor Yellow
    }
} catch {
    Write-Host "   ❌ Erreur: $_" -ForegroundColor Red
}

# Test 3: Ouvrir la page de test
Write-Host ""
Write-Host "3️⃣ Ouverture de la page de test..." -ForegroundColor Yellow
$testUrl = "http://localhost/00/htdocs/EVANTO/KIMRAH/test_recherche.html"
Start-Process $testUrl
Write-Host "   ✅ Page ouverte" -ForegroundColor Green

# Instructions
Write-Host ""
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "📋 INSTRUCTIONS" -ForegroundColor Cyan
Write-Host "=================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "✅ L'API Python est maintenant lancée sur http://localhost:8000" -ForegroundColor Green
Write-Host ""
Write-Host "🌐 Pour tester dans votre page:" -ForegroundColor Yellow
Write-Host "   1. Ouvrez votre page avec recherche_pro.php" -ForegroundColor White
Write-Host "   2. Tapez dans la barre de recherche" -ForegroundColor White
Write-Host "   3. Ouvrez la console (F12)" -ForegroundColor White
Write-Host "   4. Vérifiez les logs:" -ForegroundColor White
Write-Host "      - '✅ search_api.py est EN LIGNE'" -ForegroundColor Gray
Write-Host "      - '✅ API Python a retourné X produits'" -ForegroundColor Gray
Write-Host ""
Write-Host "📊 Console du navigateur (F12):" -ForegroundColor Yellow
Write-Host "   Vous devriez voir:" -ForegroundColor White
Write-Host "   🚀 Kimrah Smart Search Engine" -ForegroundColor Gray
Write-Host "   ✅ search_api.py est EN LIGNE" -ForegroundColor Gray
Write-Host "   🔍 Autocomplete démarré pour: 'votre texte'" -ForegroundColor Gray
Write-Host "   ✅ API Python a retourné X produits" -ForegroundColor Gray
Write-Host ""
Write-Host "🔧 Terminal Python:" -ForegroundColor Yellow
Write-Host "   Un autre terminal s'est ouvert avec l'API Python" -ForegroundColor White
Write-Host "   Vous devriez voir:" -ForegroundColor White
Write-Host "   - Uvicorn running on http://127.0.0.1:8000" -ForegroundColor Gray
Write-Host "   - POST /search 200 OK" -ForegroundColor Gray
Write-Host ""
Write-Host "❌ Si l'autocomplete ne fonctionne pas:" -ForegroundColor Red
Write-Host "   1. Vérifiez la console (F12) pour les erreurs" -ForegroundColor White
Write-Host "   2. Vérifiez que le terminal Python n'a pas d'erreurs" -ForegroundColor White
Write-Host "   3. Testez manuellement:" -ForegroundColor White
Write-Host "      curl -X POST http://localhost:8000/search \" -ForegroundColor Gray
Write-Host "        -H 'Content-Type: application/json' \" -ForegroundColor Gray
Write-Host "        -d '{\"keyword\":\"test\",\"limit\":5}'" -ForegroundColor Gray
Write-Host ""
Write-Host "🛑 Pour arrêter l'API:" -ForegroundColor Yellow
Write-Host "   Fermez le terminal Python ou appuyez sur Ctrl+C" -ForegroundColor White
Write-Host ""

Write-Host "Appuyez sur une touche pour fermer..." -ForegroundColor Gray
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
