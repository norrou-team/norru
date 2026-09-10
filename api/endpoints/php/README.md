# API Endpoints PHP Centralisés

Ce dossier contient tous les endpoints JSON API utilisés par l'application mobile Nouru.

## Structure

Tous les endpoints JSON API sont centralisés ici pour maintenir une structure homogène et facile à gérer.

```
api/endpoints/php/
├── README.md (ce fichier)
├── ajax_login_customer.php          # Auth
├── ajax_logout_customer.php         # Auth
├── ajax_get_profile.php             # Profile
├── ajax_update_profile.php          # Profile
├── ajax_products_admin.php          # Products
├── ajax_load_products.php           # Products
├── api_boutiques_mobile.php         # Stores (Liste boutiques avec filtres)
├── ajax_live_admin.php              # Live
├── ajax_live_like.php               # Live
├── ajax_live_share.php              # Live
├── ajax_dashboard_header_metrics.php # Dashboard
├── ajax_dashboard_insights.php       # Dashboard
├── ajax_dashboard_live_metrics.php   # Dashboard
├── subscriber.php                    # Marketing (anciennement boutique/admin_fin/)
├── social-media.php                  # Marketing
└── slider.php                        # Marketing
```

## Accès aux Endpoints

Les endpoints sont définis dans le registre TypeScript (`nouru_/app/src/api/endpoints`) et le chemin résolve automatiquement vers ce dossier.

**Backend PHP :** Les fichiers PHP restent à la racine du projet également à titre de rétrocompatibilité.

**Frontend Mobile :** Les requêtes passent par `apiGetJson()` qui utilise le chemin défini dans le registre d'endpoints.

## Registre des Endpoints

| Domain | Endpoint | Fichier |
|--------|----------|---------|
| **auth** | loginCustomer | ajax_login_customer.php |
| | logoutCustomer | ajax_logout_customer.php |
| **profile** | getProfile | ajax_get_profile.php |
| | updateProfile | ajax_update_profile.php |
| **products** | productsAdmin | ajax_products_admin.php |
| | loadProducts | ajax_load_products.php |
| **stores** | listStores | api_boutiques_mobile.php |
| **live** | liveAdmin | ajax_live_admin.php |
| | liveLike | ajax_live_like.php |
| | liveShare | ajax_live_share.php |
| **dashboard** | headerMetrics | ajax_dashboard_header_metrics.php |
| | insights | ajax_dashboard_insights.php |
| | liveMetrics | ajax_dashboard_live_metrics.php |
| **marketing** | subscribers | subscriber.php |
| | socialMedia | social-media.php |
| | sliders | slider.php |

## Chemins de Requête

Tous les endpoints résolvent via `/api/endpoints/php/[nomfichier]` depuis la racine du projet.

**Exemple :**
```javascript
// Frontend
const path = endpoints.auth.loginCustomer.path;
// Résout à : "/api/endpoints/php/ajax_login_customer.php"
const response = await apiPostJson(path, { email, password });
```

## Maintenance

Lors de l'ajout d'un nouvel endpoint :

1. Créer le fichier `.php` dans ce dossier
2. Enregistrer le endpoint dans un fichier domainEndpoints.ts (ex: `storesEndpoints.ts`)
3. Mettre à jour ce README avec le nouveau chemin et le mapping

## Rétrocompatibilité

Les fichiers PHP originaux restent à la racine du projet pour la rétrocompatibilité avec les autres branchements.
Au moment de la migration complète, ces fichiers pourront être supprimés.
