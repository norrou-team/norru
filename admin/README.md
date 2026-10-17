# Nouru Admin — Panneau d'administration

Panneau d'administration complet pour l'application mobile Nouru, connecté directement à la base MySQL `kimrah` (XAMPP).

## 🚀 Accès rapide

Démarre Apache + MySQL dans XAMPP, puis ouvre dans ton navigateur :

```
http://localhost/00/htdocs/EVANTO/KIMRAH/nouru_/app/admin/
```

### Compte par défaut (créé automatiquement au 1er accès)

| Champ | Valeur |
|---|---|
| Identifiant | `admin` |
| Mot de passe | `Nouru@2026` |
| Rôle | `superadmin` |

**⚠ Change le mot de passe immédiatement après la 1ère connexion** depuis le menu *Administrateurs*.

## 📦 Ce qui est installé

- **Tables créées automatiquement** (sans toucher aux tables Nouru existantes) :
  - `admin_users` — comptes admin
  - `admin_activity_log` — journal d'actions
  - `admin_sessions` — sessions
  - `admin_settings` — paramètres clé/valeur
- Toutes ces tables utilisent `IF NOT EXISTS` et un fallback bcrypt sûr.

Le fichier SQL manuel est aussi dans [sql/admin_init.sql](sql/admin_init.sql) si tu veux l'exécuter via phpMyAdmin.

## 🧠 Système intelligent & adaptatif

Le panneau détecte automatiquement les vraies tables de Nouru (`customer` ou `users`, `product` ou `products`, `boutique` ou `shop`, etc.) et s'adapte aux colonnes présentes. Zéro contenu factice — tout provient de la base.

## 🔧 Fonctionnalités

### Temps réel (auto-refresh sans recharger la page)
- Cartes statistiques du dashboard — toutes les 15s
- Flux des dernières commandes / utilisateurs / boutiques / messages — toutes les 15s
- Graphiques Chart.js — toutes les 30s
- Messagerie — toutes les 10s
- Fil d'une conversation ouverte — toutes les 5s

### Actions en 1 clic (AJAX, sans rechargement)
- **Boutiques** : approuver / activer / suspendre / rejeter
- **Commandes** : vérifier / valider / expédier / livrer / annuler
- **Utilisateurs** : activer / suspendre / bannir
- **Produits** : activer / suspendre / mettre en vedette
- **Paiements** : approuver / rejeter / rembourser
- **Avis** : approuver / rejeter
- **Coupons** : activer / désactiver
- **Lives** : terminer / bloquer

Chaque action est **journalisée** et déclenche une **notification** dans l'app mobile Nouru (via la table `notification` existante) quand une boutique, commande ou paiement change de statut.

### Modules complets
| Module | Fonctions |
|---|---|
| 📊 Dashboard | 12 KPI live + 5 graphiques + 4 flux temps réel |
| 🛒 Commandes | Liste, recherche, filtres statut, vérification, suivi complet |
| 📦 Produits | Catalogue, stock, modération, mise en vedette |
| 🏷️ Catégories | Arborescence |
| 💳 Paiements | Validation, remboursement |
| 🎟️ Coupons | Gestion codes promo |
| 👥 Utilisateurs | Fiche, suspension, bannissement |
| 🏪 Boutiques | Activation, suspension — synchronisé app |
| ⭐ Avis | Modération |
| 💬 Messagerie | Chat temps réel, fil complet par conversation |
| 🎥 Lives | Suivi LiveKit, blocage |
| 🔔 Notifications | Historique |
| 📈 Rapports | CA, panier moyen, taux d'annulation, croissance |
| ⚙️ Paramètres | Config système, mode maintenance |
| 🛡️ Administrateurs | Gestion comptes admin, rôles, réinit mdp |
| 📜 Journaux | Audit trail des 200 dernières actions admin |

### Sécurité
- **Authentification obligatoire** sur toutes les pages (sauf `login.php`)
- Mots de passe hachés avec `password_hash()` + `password_verify()`
- **CSRF token** sur tous les formulaires et actions AJAX
- **Requêtes préparées PDO** partout — zéro injection SQL
- **Échappement HTML** systématique avec `htmlspecialchars()`
- **Session timeout** après 2h d'inactivité
- **Rôles** : viewer / moderator / admin / superadmin
- **Journalisation** complète : connexions, créations, modifications, suppressions

## 🗂️ Structure

```
nouru_/app/admin/
├── index.php            → redirection login/dashboard
├── login.php            → connexion sécurisée
├── logout.php
├── dashboard.php        → cockpit temps réel
├── includes/
│   ├── config.php       → connexion PDO + CSRF + auto-init
│   ├── auth.php         → session admin + rôles
│   ├── functions.php    → helpers (e, badge, fmt_money, etc.)
│   ├── schema.php       → détection intelligente des tables Nouru
│   ├── list_renderer.php→ moteur CRUD universel
│   ├── header.php, sidebar.php, footer.php
├── api/
│   ├── stats.php        → stats JSON (polling 15s)
│   ├── charts.php       → données Chart.js
│   ├── actions.php      → actions AJAX (approuver, suspendre, etc.)
│   └── feed.php         → fragments HTML temps réel
├── modules/             → 16 modules fonctionnels
└── sql/
    └── admin_init.sql   → schéma des tables admin
```

## 🔗 Intégration avec l'app Nouru

Le panneau **lit et écrit** directement dans la même base `kimrah`. Chaque action admin produit un effet immédiat :

| Action admin | Effet dans l'app mobile Nouru |
|---|---|
| Approuver une boutique | Le vendeur peut vendre immédiatement |
| Suspendre un utilisateur | Déconnexion forcée au prochain appel API |
| Vérifier/valider une commande | Statut mis à jour en temps réel côté app |
| Approuver un paiement | Déclenche la préparation de la commande |
| Rembourser | Mise à jour wallet + notification push |

Les notifications sont injectées dans la table `notification` existante → l'app les reçoit via le polling habituel + push Expo.

## 🛠️ Dépannage

- **Erreur de connexion MySQL** : vérifier que MySQL tourne dans XAMPP et que la base `kimrah` existe.
- **Session expirée immédiatement** : vérifier que `session.save_path` est accessible en écriture (dans php.ini).
- **Tables manquantes** : le fichier `sql/admin_init.sql` crée les tables admin ; les tables Nouru elles-mêmes doivent déjà exister.
- **Erreur 404 sur `/api/stats.php`** : vérifier que l'URL de base correspond au chemin dans ton XAMPP.

## 📝 Changelog

- **v1.0.0** — Initial release. 16 modules, temps réel, actions AJAX, CSRF, journaux, Chart.js.
