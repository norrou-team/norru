#!/bin/bash

# Script Linux/Mac pour tester et maintenir le système de produits récemment consultés
# Usage: ./test_system.sh

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction pour afficher le menu
show_menu() {
    clear
    echo -e "${BLUE}========================================${NC}"
    echo -e "${BLUE} KIMRAH - Produits Récemment Consultés${NC}"
    echo -e "${BLUE} Utilitaire de Test et Maintenance${NC}"
    echo -e "${BLUE}========================================${NC}"
    echo ""
    echo "1. Diagnostic complet du système"
    echo "2. Générer des événements de test"
    echo "3. Exécuter le nettoyage (CRON)"
    echo "4. Tester l'endpoint AJAX"
    echo "5. Voir les logs"
    echo "6. Créer les index SQL"
    echo "7. Vérifier les performances"
    echo "8. Quitter"
    echo ""
}

# Fonction de diagnostic
run_diagnostic() {
    echo -e "${YELLOW}=== Exécution du diagnostic ===${NC}"
    php diagnostic_recent_products.php > /tmp/diagnostic_output.html
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Diagnostic exécuté avec succès${NC}"
        echo ""
        read -p "Ouvrir le rapport dans le navigateur ? (o/n) " -n 1 -r
        echo ""
        if [[ $REPLY =~ ^[Oo]$ ]]; then
            if command -v xdg-open > /dev/null; then
                xdg-open /tmp/diagnostic_output.html
            elif command -v open > /dev/null; then
                open /tmp/diagnostic_output.html
            else
                echo -e "${RED}✗ Impossible d'ouvrir le navigateur automatiquement${NC}"
            fi
        fi
    else
        echo -e "${RED}✗ Erreur lors de l'exécution du diagnostic${NC}"
    fi
}

# Fonction pour générer des événements de test
generate_events() {
    echo -e "${YELLOW}=== Génération d'événements de test ===${NC}"
    result=$(php generate_test_events.php)
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Événements générés avec succès${NC}"
        echo "$result" | python -m json.tool 2>/dev/null || echo "$result"
    else
        echo -e "${RED}✗ Erreur lors de la génération${NC}"
        echo "$result"
    fi
}

# Fonction de nettoyage
run_cleanup() {
    echo -e "${YELLOW}=== Exécution du nettoyage ===${NC}"
    php cron_cleanup_old_analytics.php
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Nettoyage terminé${NC}"
    else
        echo -e "${RED}✗ Erreur lors du nettoyage${NC}"
    fi
}

# Fonction pour tester l'endpoint AJAX
test_ajax() {
    echo -e "${YELLOW}=== Test de l'endpoint AJAX ===${NC}"
    
    if command -v curl > /dev/null; then
        result=$(curl -s "http://localhost/EVANTO/KIMRAH/ajax_recent_products.php?limit=8")
        echo "$result" | python -m json.tool 2>/dev/null || echo "$result"
    else
        echo -e "${RED}✗ curl n'est pas installé${NC}"
        echo "Installation : sudo apt-get install curl (Ubuntu/Debian)"
    fi
}

# Fonction pour voir les logs
view_logs() {
    echo -e "${YELLOW}=== Logs de nettoyage ===${NC}"
    
    if [ -f "logs/analytics_cleanup.log" ]; then
        tail -n 50 logs/analytics_cleanup.log
    else
        echo -e "${YELLOW}⚠ Aucun log trouvé. Le fichier sera créé lors du premier nettoyage.${NC}"
    fi
}

# Fonction pour créer les index SQL
create_indexes() {
    echo -e "${YELLOW}=== Création des index SQL ===${NC}"
    echo ""
    read -p "Nom de la base de données : " dbname
    read -p "Utilisateur MySQL : " dbuser
    echo ""
    
    mysql -u "$dbuser" -p "$dbname" < optimize_analytics_indexes.sql
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Index créés avec succès${NC}"
    else
        echo -e "${RED}✗ Erreur lors de la création des index${NC}"
        echo "Vous pouvez aussi exécuter le script manuellement :"
        echo "mysql -u $dbuser -p $dbname < optimize_analytics_indexes.sql"
    fi
}

# Fonction pour vérifier les performances
check_performance() {
    echo -e "${YELLOW}=== Test de performance ===${NC}"
    
    if command -v curl > /dev/null; then
        total=0
        iterations=10
        
        echo "Exécution de $iterations requêtes..."
        
        for i in $(seq 1 $iterations); do
            start=$(date +%s%3N)
            curl -s "http://localhost/EVANTO/KIMRAH/ajax_recent_products.php?limit=8" > /dev/null
            end=$(date +%s%3N)
            duration=$((end - start))
            total=$((total + duration))
            echo -n "."
        done
        
        echo ""
        avg=$((total / iterations))
        
        echo ""
        echo -e "Temps moyen : ${BLUE}${avg}ms${NC}"
        
        if [ $avg -lt 100 ]; then
            echo -e "${GREEN}✓ Excellentes performances !${NC}"
        elif [ $avg -lt 300 ]; then
            echo -e "${YELLOW}⚠ Performances correctes${NC}"
        else
            echo -e "${RED}✗ Performances à améliorer (vérifiez les index)${NC}"
        fi
    else
        echo -e "${RED}✗ curl n'est pas installé${NC}"
    fi
}

# Boucle principale
while true; do
    show_menu
    read -p "Votre choix (1-8) : " choice
    
    case $choice in
        1) run_diagnostic ;;
        2) generate_events ;;
        3) run_cleanup ;;
        4) test_ajax ;;
        5) view_logs ;;
        6) create_indexes ;;
        7) check_performance ;;
        8) 
            echo -e "${GREEN}Au revoir !${NC}"
            exit 0
            ;;
        *)
            echo -e "${RED}✗ Choix invalide${NC}"
            ;;
    esac
    
    echo ""
    read -p "Appuyez sur Entrée pour continuer..."
done
