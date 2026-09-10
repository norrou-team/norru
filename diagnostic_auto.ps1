# ═══════════════════════════════════════════════════════════════
# 🔍 DIAGNOSTIC AUTOMATIQUE COMPLET
# ═══════════════════════════════════════════════════════════════

Write-Host ""
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   🔍 DIAGNOSTIC AUTOMATIQUE - RECHERCHE INTELLIGENTE" -ForegroundColor White
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""

$errors = 0
$warnings = 0
$success = 0

# ───────────────────────────────────────────────────────────────
# 1. VÉRIFICATION XAMPP
# ───────────────────────────────────────────────────────────────
Write-Host "📦 1. Vérification XAMPP..." -ForegroundColor Yellow

$apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
if ($apacheRunning) {
    Write-Host "   ✅ Apache est lancé" -ForegroundColor Green
    $success++
} else {
    Write-Host "   ❌ Apache N'EST PAS lancé" -ForegroundColor Red
    $errors++
}

$mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if ($mysqlRunning) {
    Write-Host "   ✅ MySQL est lancé" -ForegroundColor Green
    $success++
} else {
    Write-Host "   ❌ MySQL N'EST PAS lancé" -ForegroundColor Red
    $errors++
}

# ───────────────────────────────────────────────────────────────
# 2. VÉRIFICATION API PYTHON
# ───────────────────────────────────────────────────────────────
Write-Host ""
Write-Host "🐍 2. Vérification API Python..." -ForegroundColor Yellow

$pythonRunning = Get-Process -Name "python" -ErrorAction SilentlyContinue | Where-Object {
    $cmdLine = (Get-WmiObject Win32_Process -Filter "ProcessId = $($_.Id)" -ErrorAction SilentlyContinue).CommandLine
    $cmdLine -like "*search_api.py*"
}

if ($pythonRunning) {
    Write-Host "   ✅ Processus Python (search_api.py) détecté" -ForegroundColor Green
    $success++
} else {
    Write-Host "   ⚠️  Processus Python (search_api.py) NON détecté" -ForegroundColor Yellow
    $warnings++
}

# Test de connexion au port 8000
Write-Host "   🔌 Test du port 8000..." -NoNewline
$portTest = Test-NetConnection -ComputerName localhost -Port 8000 -InformationLevel Quiet -WarningAction SilentlyContinue
if ($portTest) {
    Write-Host " ✅ Port ouvert" -ForegroundColor Green
    $success++
} else {
    Write-Host " ❌ Port fermé" -ForegroundColor Red
    $errors++
}

# Test HTTP
Write-Host "   🌐 Test HTTP de l'API..." -NoNewline
try {
    $response = Invoke-WebRequest -Uri "http://localhost:8000/" -TimeoutSec 3 -ErrorAction Stop
    Write-Host " ✅ API répond" -ForegroundColor Green
    $success++
} catch {
    Write-Host " ❌ API ne répond pas" -ForegroundColor Red
    $errors++
}

# ───────────────────────────────────────────────────────────────
# 3. VÉRIFICATION FICHIERS
# ───────────────────────────────────────────────────────────────
Write-Host ""
Write-Host "📁 3. Vérification des fichiers..." -ForegroundColor Yellow

$files = @(
    "search_api.py",
    "recherche_pro.php",
    "partials\footer.php",
    "diagnostic_complet.html"
)

foreach ($file in $files) {
    $path = "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\$file"
    if (Test-Path $path) {
        Write-Host "   ✅ $file" -ForegroundColor Green
        $success++
    } else {
        Write-Host "   ❌ $file MANQUANT" -ForegroundColor Red
        $errors++
    }
}

# ───────────────────────────────────────────────────────────────
# 4. VÉRIFICATION BASE DE DONNÉES
# ───────────────────────────────────────────────────────────────
Write-Host ""
Write-Host "🗄️  4. Test connexion MySQL..." -ForegroundColor Yellow

$mysqlPath = "C:\xampp\mysql\bin\mysql.exe"
if (Test-Path $mysqlPath) {
    Write-Host "   ✅ MySQL client trouvé" -ForegroundColor Green
    $success++
    
    # Test simple de connexion
    $testQuery = "SELECT 1"
    try {
        & $mysqlPath -u root -e $testQuery 2>$null
        if ($LASTEXITCODE -eq 0) {
            Write-Host "   ✅ Connexion MySQL OK" -ForegroundColor Green
            $success++
        } else {
            Write-Host "   ⚠️  Connexion MySQL: Vérifier les credentials" -ForegroundColor Yellow
            $warnings++
        }
    } catch {
        Write-Host "   ⚠️  Impossible de tester la connexion" -ForegroundColor Yellow
        $warnings++
    }
} else {
    Write-Host "   ⚠️  MySQL client non trouvé à l'emplacement standard" -ForegroundColor Yellow
    $warnings++
}

# ───────────────────────────────────────────────────────────────
# 5. TEST RECHERCHE
# ───────────────────────────────────────────────────────────────
Write-Host ""
Write-Host "🔍 5. Test de recherche..." -ForegroundColor Yellow

if ($portTest) {
    try {
        $body = @{
            keyword = "test"
            limit = 5
        } | ConvertTo-Json
        
        $response = Invoke-RestMethod -Uri "http://localhost:8000/search" -Method Post -Body $body -ContentType "application/json" -TimeoutSec 5
        
        if ($response.error) {
            Write-Host "   ⚠️  Erreur SQL: $($response.error)" -ForegroundColor Yellow
            $warnings++
        } else {
            Write-Host "   ✅ Recherche fonctionnelle ($($response.products.Count) produits)" -ForegroundColor Green
            $success++
        }
    } catch {
        Write-Host "   ❌ Erreur lors du test: $($_.Exception.Message)" -ForegroundColor Red
        $errors++
    }
} else {
    Write-Host "   ⏭️  Ignoré (API non accessible)" -ForegroundColor Gray
}

# ───────────────────────────────────────────────────────────────
# 6. RÉSUMÉ
# ───────────────────────────────────────────────────────────────
Write-Host ""
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   📊 RÉSUMÉ DU DIAGNOSTIC" -ForegroundColor White
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""
Write-Host "   ✅ Réussites : $success" -ForegroundColor Green
Write-Host "   ⚠️  Avertissements : $warnings" -ForegroundColor Yellow
Write-Host "   ❌ Erreurs : $errors" -ForegroundColor Red
Write-Host ""

# ───────────────────────────────────────────────────────────────
# 7. ACTIONS RECOMMANDÉES
# ───────────────────────────────────────────────────────────────
if ($errors -gt 0 -or $warnings -gt 0) {
    Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
    Write-Host "   🔧 ACTIONS RECOMMANDÉES" -ForegroundColor White
    Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
    Write-Host ""
    
    if (-not $apacheRunning) {
        Write-Host "   → Démarrer Apache depuis le panneau XAMPP" -ForegroundColor Yellow
    }
    
    if (-not $mysqlRunning) {
        Write-Host "   → Démarrer MySQL depuis le panneau XAMPP" -ForegroundColor Yellow
    }
    
    if (-not $portTest) {
        Write-Host "   → Lancer l'API: python search_api.py" -ForegroundColor Yellow
        Write-Host "   → OU double-cliquer sur: relancer_api.bat" -ForegroundColor Yellow
    }
    
    Write-Host ""
}

# ───────────────────────────────────────────────────────────────
# 8. OUVERTURE DES OUTILS DE DIAGNOSTIC
# ───────────────────────────────────────────────────────────────
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   🛠️  OUTILS DE DIAGNOSTIC" -ForegroundColor White
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""
Write-Host "Voulez-vous ouvrir les outils de diagnostic ?" -ForegroundColor White
Write-Host ""
Write-Host "[1] diagnostic_complet.html (Recommandé)" -ForegroundColor Cyan
Write-Host "[2] http://localhost/00/htdocs/EVANTO/KIMRAH/index.php" -ForegroundColor Cyan
Write-Host "[3] Relancer l'API Python" -ForegroundColor Cyan
Write-Host "[4] Lire le guide de dépannage (GUIDE_DEPANNAGE.txt)" -ForegroundColor Cyan
Write-Host "[Q] Quitter" -ForegroundColor Gray
Write-Host ""

$choice = Read-Host "Votre choix"

switch ($choice) {
    "1" {
        Write-Host ""
        Write-Host "📋 Ouverture de diagnostic_complet.html..." -ForegroundColor Green
        Start-Process "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\diagnostic_complet.html"
    }
    "2" {
        Write-Host ""
        Write-Host "🌐 Ouverture de index.php..." -ForegroundColor Green
        Start-Process "http://localhost/00/htdocs/EVANTO/KIMRAH/index.php"
    }
    "3" {
        Write-Host ""
        Write-Host "🚀 Relancement de l'API..." -ForegroundColor Green
        Start-Process "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\relancer_api.bat"
    }
    "4" {
        Write-Host ""
        Write-Host "📖 Ouverture du guide..." -ForegroundColor Green
        Start-Process "notepad.exe" -ArgumentList "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\GUIDE_DEPANNAGE.txt"
    }
    default {
        Write-Host ""
        Write-Host "👋 Au revoir !" -ForegroundColor Cyan
    }
}

Write-Host ""
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""
