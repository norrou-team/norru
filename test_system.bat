@echo off
REM Script Windows pour tester et maintenir le système de produits récemment consultés
REM Usage: Double-cliquer sur ce fichier pour voir le menu

:MENU
cls
echo ========================================
echo  KIMRAH - Produits Recemment Consultes
echo  Utilitaire de Test et Maintenance
echo ========================================
echo.
echo 1. Diagnostic complet du systeme
echo 2. Generer des evenements de test
echo 3. Executer le nettoyage (CRON)
echo 4. Tester l'endpoint AJAX
echo 5. Ouvrir la page de test HTML
echo 6. Voir les logs
echo 7. Creer les index SQL
echo 8. Quitter
echo.
set /p choice="Votre choix (1-8): "

if "%choice%"=="1" goto DIAGNOSTIC
if "%choice%"=="2" goto GENERATE
if "%choice%"=="3" goto CLEANUP
if "%choice%"=="4" goto TEST_AJAX
if "%choice%"=="5" goto OPEN_HTML
if "%choice%"=="6" goto VIEW_LOGS
if "%choice%"=="7" goto CREATE_INDEXES
if "%choice%"=="8" goto END
goto MENU

:DIAGNOSTIC
echo.
echo === Execution du diagnostic ===
php diagnostic_recent_products.php
echo.
echo Voulez-vous ouvrir le rapport dans le navigateur ? (O/N)
set /p open="Reponse: "
if /i "%open%"=="O" start http://localhost/EVANTO/KIMRAH/diagnostic_recent_products.php
pause
goto MENU

:GENERATE
echo.
echo === Generation d'evenements de test ===
php generate_test_events.php
pause
goto MENU

:CLEANUP
echo.
echo === Execution du nettoyage ===
php cron_cleanup_old_analytics.php
pause
goto MENU

:TEST_AJAX
echo.
echo === Test de l'endpoint AJAX ===
start http://localhost/EVANTO/KIMRAH/ajax_recent_products.php?limit=8
pause
goto MENU

:OPEN_HTML
echo.
echo === Ouverture de la page de test ===
start http://localhost/EVANTO/KIMRAH/test_recent_products.html
pause
goto MENU

:VIEW_LOGS
echo.
echo === Derniers logs ===
if exist logs\analytics_cleanup.log (
    type logs\analytics_cleanup.log | more
) else (
    echo Aucun log trouve. Le fichier sera cree lors du premier nettoyage.
)
pause
goto MENU

:CREATE_INDEXES
echo.
echo === Creation des index SQL ===
echo.
echo Pour creer les index, executez cette commande :
echo.
echo mysql -u root -p votre_database ^< optimize_analytics_indexes.sql
echo.
echo OU ouvrez phpMyAdmin et executez le contenu de optimize_analytics_indexes.sql
echo.
pause
goto MENU

:END
echo.
echo Au revoir !
timeout /t 2
exit
