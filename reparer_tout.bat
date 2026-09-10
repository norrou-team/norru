@echo off
chcp 65001 >nul
title Diagnostic et Réparation Automatique - Autocomplete

echo.
echo ═══════════════════════════════════════════════════════════════
echo    🔧 DIAGNOSTIC ET RÉPARATION AUTOMATIQUE
echo ═══════════════════════════════════════════════════════════════
echo.

cd /d "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH"

:: ────────────────────────────────────────────────────────────────
:: 1. ARRÊT PYTHON
:: ────────────────────────────────────────────────────────────────
echo [1/6] 🛑 Arrêt de tous les processus Python...
taskkill /F /IM python.exe /T >nul 2>&1
taskkill /F /IM pythonw.exe /T >nul 2>&1
timeout /t 2 /nobreak >nul
echo      ✅ Python arrêté

:: ────────────────────────────────────────────────────────────────
:: 2. LIBÉRATION PORT 8000
:: ────────────────────────────────────────────────────────────────
echo [2/6] 🔓 Libération du port 8000...
for /f "tokens=5" %%a in ('netstat -ano ^| findstr :8000 ^| findstr LISTENING') do (
    taskkill /F /PID %%a >nul 2>&1
)
timeout /t 1 /nobreak >nul
echo      ✅ Port 8000 libéré

:: ────────────────────────────────────────────────────────────────
:: 3. VÉRIFICATION MySQL
:: ────────────────────────────────────────────────────────────────
echo [3/6] 🗄️  Vérification MySQL...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo      ✅ MySQL est actif
) else (
    echo      ⚠️  MySQL n'est pas actif
    echo      → Démarrez MySQL depuis XAMPP Control Panel
    pause
)

:: ────────────────────────────────────────────────────────────────
:: 4. TEST STRUCTURE BASE DE DONNÉES
:: ────────────────────────────────────────────────────────────────
echo [4/6] 📊 Test structure base de données...
C:\xampp\mysql\bin\mysql.exe -u root -e "USE kimrah; DESCRIBE tbl_product_attributes;" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo      ✅ Table tbl_product_attributes existe
) else (
    echo      ⚠️  Table tbl_product_attributes manquante
    echo      → Exécutez setup_search_tables.sql
)

C:\xampp\mysql\bin\mysql.exe -u root -e "USE kimrah; DESCRIBE tbl_product_vectors;" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo      ✅ Table tbl_product_vectors existe
) else (
    echo      ⚠️  Table tbl_product_vectors manquante
    echo      → Exécutez setup_search_tables.sql
)

:: ────────────────────────────────────────────────────────────────
:: 5. RELANCE API
:: ────────────────────────────────────────────────────────────────
echo [5/6] 🚀 Relance de l'API avec nouveau code...
start "Kimrah Search API" cmd /k "echo Démarrage API... && python search_api.py"
echo      ⏳ Attente démarrage (10 secondes)...
timeout /t 10 /nobreak >nul

:: ────────────────────────────────────────────────────────────────
:: 6. TEST API
:: ────────────────────────────────────────────────────────────────
echo [6/6] 🧪 Test de l'API...

:: Test simple GET
curl -s http://localhost:8000/ >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo      ✅ API répond sur http://localhost:8000/
    
    :: Test recherche
    echo      🔍 Test recherche...
    curl -X POST http://localhost:8000/search -H "Content-Type: application/json" -d "{\"keyword\":\"test\",\"limit\":5}" -o test_response.json 2>nul
    
    findstr /C:"error" test_response.json >nul 2>&1
    if %ERRORLEVEL% EQU 0 (
        echo      ⚠️  Erreur SQL détectée dans la réponse
        echo.
        echo      📝 Contenu de la réponse:
        type test_response.json
        echo.
        echo.
        echo      💡 SOLUTION:
        echo      Les tables utilisent probablement 'product_id' au lieu de 'p_id'
        echo.
        echo      Exécutez dans phpMyAdmin (http://localhost/phpmyadmin):
        echo.
        echo      ALTER TABLE tbl_product_attributes CHANGE COLUMN product_id p_id INT NOT NULL;
        echo      ALTER TABLE tbl_product_vectors CHANGE COLUMN product_id p_id INT NOT NULL;
        echo      ALTER TABLE tbl_analytics_events CHANGE COLUMN product_id p_id INT;
        echo.
        echo      Puis relancez ce script.
    ) else (
        echo      ✅ Recherche fonctionne sans erreur SQL !
        echo.
        echo      🎉 TOUT EST OK !
        echo.
        echo      Testez maintenant:
        echo      1. Ouvrez: diagnostic_complet.html
        echo      2. Tapez dans le champ de test
        echo      3. Ouvrez: index.php et tapez dans la recherche
    )
    
    del test_response.json >nul 2>&1
) else (
    echo      ❌ API ne répond pas
    echo      → Vérifiez la fenêtre "Kimrah Search API" pour les erreurs
)

echo.
echo ═══════════════════════════════════════════════════════════════
echo    📋 RÉSUMÉ
echo ═══════════════════════════════════════════════════════════════
echo.
echo Si tout est ✅ ci-dessus, l'autocomplete devrait fonctionner !
echo.
echo Sinon, consultez: SOLUTION_PRODUCT_ID.txt
echo.
pause
