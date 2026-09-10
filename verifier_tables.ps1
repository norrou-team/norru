# ═══════════════════════════════════════════════════════════════
# VÉRIFICATION DES TABLES ET COLONNES MYSQL
# ═══════════════════════════════════════════════════════════════

Write-Host ""
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   🗄️  VÉRIFICATION BASE DE DONNÉES" -ForegroundColor White
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""

$mysqlPath = "C:\xampp\mysql\bin\mysql.exe"

if (!(Test-Path $mysqlPath)) {
    Write-Host "❌ MySQL introuvable à : $mysqlPath" -ForegroundColor Red
    Write-Host "⚠️  Ajustez le chemin si nécessaire" -ForegroundColor Yellow
    pause
    exit
}

Write-Host "✅ MySQL trouvé" -ForegroundColor Green
Write-Host ""

# Tables à vérifier
$tables = @(
    "tbl_product",
    "tbl_product_attributes",
    "tbl_product_vectors",
    "tbl_analytics_events",
    "tbl_search_dictionary"
)

Write-Host "📊 Vérification des tables..." -ForegroundColor Yellow
Write-Host ""

foreach ($table in $tables) {
    Write-Host "🔍 Table: $table" -ForegroundColor Cyan
    
    # Vérifier si la table existe
    $checkTable = "USE kimrah; SHOW TABLES LIKE '$table';"
    $result = & $mysqlPath -u root -e $checkTable 2>&1
    
    if ($LASTEXITCODE -ne 0 -or $result -notlike "*$table*") {
        Write-Host "   ❌ Table n'existe PAS" -ForegroundColor Red
        Write-Host ""
        continue
    }
    
    Write-Host "   ✅ Table existe" -ForegroundColor Green
    
    # Afficher les colonnes
    $showColumns = "USE kimrah; DESCRIBE $table;"
    $columns = & $mysqlPath -u root -e $showColumns 2>&1
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host "   📋 Colonnes:" -ForegroundColor Gray
        
        # Vérifier les colonnes importantes
        if ($columns -like "*p_id*") {
            Write-Host "      ✅ p_id trouvée" -ForegroundColor Green
        } elseif ($columns -like "*product_id*") {
            Write-Host "      ⚠️  product_id trouvée (devrait être p_id)" -ForegroundColor Yellow
        }
        
        if ($table -eq "tbl_product_vectors") {
            if ($columns -like "*feature_vector*") {
                Write-Host "      ✅ feature_vector trouvée" -ForegroundColor Green
            } else {
                Write-Host "      ❌ feature_vector MANQUANTE" -ForegroundColor Red
            }
            
            if ($columns -like "*image_vector*") {
                Write-Host "      ✅ image_vector trouvée" -ForegroundColor Green
            } else {
                Write-Host "      ❌ image_vector MANQUANTE" -ForegroundColor Red
            }
        }
    }
    
    Write-Host ""
}

Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   📝 RECOMMANDATIONS" -ForegroundColor White
Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""

Write-Host "Si des tables MANQUENT :" -ForegroundColor Yellow
Write-Host "  → Exécutez : setup_search_tables.sql" -ForegroundColor White
Write-Host ""

Write-Host "Si des colonnes sont 'product_id' au lieu de 'p_id' :" -ForegroundColor Yellow
Write-Host "  → Les tables utilisent la mauvaise structure" -ForegroundColor White
Write-Host "  → Option 1 : Renommer les colonnes en SQL" -ForegroundColor White
Write-Host "  → Option 2 : Modifier search_api.py pour utiliser product_id" -ForegroundColor White
Write-Host ""

Write-Host "Pour tester l'API après corrections :" -ForegroundColor Yellow
Write-Host "  → Double-cliquez sur : forcer_relance_api.bat" -ForegroundColor White
Write-Host ""

pause
