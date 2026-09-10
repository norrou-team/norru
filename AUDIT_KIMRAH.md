# Audit technique & état des lieux — projet KIMRAH

**Dossier audité :** `C:\Users\HP\Desktop\KIMRAH`
**Date de l'audit :** 9 septembre 2026
**Périmètre :** audit complet (architecture, sécurité, qualité de code, dette technique, base de données, exploitation)
**Méthode :** scan statique de l'arborescence et lecture ciblée du code. Aucune exécution, aucun test d'intrusion, aucune connexion à la base de données.

---

## 1. Synthèse pour décideur

KIMRAH n'est pas un projet, c'est **cinq projets empilés dans un même dossier**, sans séparation ni contrôle de version. La partie la plus récente (`nouru_`) est correctement construite ; le socle historique, lui, cumule des vulnérabilités dont au moins une permet la prise de contrôle complète du serveur.

| Indicateur | Valeur |
|---|---|
| Fichiers scannés | 9 499 (hors `.git`, `vendor`, `node_modules`, `.venv`, `uploads`, `images`, `cache`, `tmp`) |
| Poids | 3,92 Go |
| Fichiers de code | 4 367 — **2 205 735 lignes** |
| Idem hors dossier de sauvegarde `boutique - Copie` | 2 968 fichiers — 1 372 821 lignes |
| PHP | 945 fichiers / 246 845 lignes (790 / 198 235 hors sauvegarde) |
| Python | 87 fichiers / 14 670 lignes |
| React Native (TS/TSX) | 105 fichiers / 53 328 lignes |
| SQL | 52 fichiers / 21 178 lignes |
| Documentation Markdown | 156 fichiers (dont **56 à la racine**) |
| Tables `tbl_*` référencées | 113 |
| Contrôle de version | **aucun historique** (dépôt git initialisé, 6 376 objets orphelins, **0 commit**) |

**Verdict :** le code fonctionne, mais le dépôt n'est pas exploitable en production en l'état. Trois chantiers, dans cet ordre : (1) fermer les brèches critiques, (2) mettre le projet sous git et supprimer les doublons, (3) unifier sur l'architecture `nouru_`.

**Note de gravité globale : 3,5 / 10** — sécurité 2/10, architecture 3/10, qualité de code 4/10, exploitabilité 3/10, documentation 6/10.

---

## 2. Cartographie : cinq applications dans un dossier

### 2.1 Socle e-commerce acheté
Un script PHP commercial sert de fondation, encore largement présent :

> `style/admin/inc/01 LOGIN DETAILS & PROJECT INFO.txt` :
> *« Log on to codeastro.com for more projects! — Database Name: ecommerceweb — Developed by Hammad Hassan — Recommended PHP Version 5.6, 7.4 »*

Il fournit `admin/` (78 fichiers), `style/admin/`, `views/`, `function/function.php`. Conception d'origine : PHP procédural, un fichier par écran, HTML et SQL mélangés. **Une base recommandée pour PHP 5.6/7.4 est aujourd'hui hors support.**

### 2.2 Marketplace multi-boutiques KIMRAH
La couche développée en interne : `boutique/` (210 fichiers PHP), `boutique/admin_fin/` (145 fichiers, back-office vendeur), et ~142 scripts PHP posés **directement à la racine** (`ajax_*.php`, `fetch_*.php`, `get_*.php`).

### 2.3 Moteur de recherche IA (Python)
FastAPI + `sentence-transformers` + CLIP : `api_search_v2.py` (74 Ko), `search_ai.py`, `ai_image_analyzer.py`, `config.ini`, `requirements.txt`. Recherche sémantique texte **et** image, avec embeddings pré-calculés.

### 2.4 Live commerce temps réel
`live/`, `livekit/`, `livekite/`, `ws-server/`, `realtime/`, `chat_server/` : diffusion LiveKit/WebRTC, chat, réactions, interventions spectateurs, notifications push Expo.

### 2.5 NOURU — la génération suivante
`nouru_/` (3,3 Go, 85 % du volume) : application mobile React Native/Expo (`nouru_/app/src`, 17 modules), API PHP dédiée (`nouru_/app/api_php`, 68 endpoints), micro-service d'authentification Node (`nouru_/auth-service`), paiement MaxiCash/Flutterwave, services IA. **C'est la partie la mieux construite du dépôt** — voir §6.

### 2.6 Ce que la cartographie révèle
Aucune frontière n'existe entre ces cinq ensembles : même racine web, même base `kimrah`, mêmes identifiants, imports croisés (`include("../style/admin/inc/config.php")`). Une faille dans le plus ancien composant expose les quatre autres.

---

## 3. Sécurité

Les requêtes préparées sont majoritaires — **3 016 `->prepare()` contre 220 `->query()`** — ce qui est un bon signal. Les problèmes graves sont ailleurs : dans les fichiers oubliés, les secrets en clair et les endpoints sans contrôle d'accès.

### 3.1 Critique — à traiter aujourd'hui

**C1. Upload de fichier arbitraire non authentifié → exécution de code à distance**
`boutique/bb/nv/n/css/jquery.uploadify-v2.1.4/uploadify.php`

```php
$tempFile = $_FILES['Filedata']['tmp_name'];
$targetPath = $_SERVER['DOCUMENT_ROOT'] . $_REQUEST['folder'] . '/';
$targetFile = str_replace('//','/',$targetPath) . $_FILES['Filedata']['name'];
// $fileTypes = ...   ← le contrôle d'extension est commenté
move_uploaded_file($tempFile,$targetFile);
```

Aucune authentification, aucun filtre d'extension (le code de vérification a été mis en commentaire), et le dossier de destination est piloté par `$_REQUEST['folder']` — donc traversée de répertoire libre. Un `POST` suffit à déposer un webshell PHP n'importe où dans la racine web. Uploadify 2.1.4 date de **novembre 2010** et cette faille est publiquement documentée depuis plus de dix ans.
→ ✔️ **Corrigé le 9 septembre 2026** : `boutique/bb/nv/n/css/jquery.uploadify-v2.1.4/` et sa copie dans `boutique - Copie/` supprimés après vérification qu'aucun fichier `.php`, `.js`, `.html`, `.tsx` ou `.css` du projet ne référence uploadify (voir `PLAN_RESTRUCTURATION_KIMRAH.md`, FEAT-00C).

**C2. Identifiants administrateur par défaut, en clair, dans la racine web — 12 copies**

> **Correction du 9 septembre 2026** : cette section annonçait initialement 2 copies. Un balayage exhaustif du dossier en a trouvé **12**. Les 12 ont été supprimées le même jour (voir `PLAN_RESTRUCTURATION_KIMRAH.md`, FEAT-00B). Le mot de passe administrateur, lui, **reste à changer**.

Le fichier `01 LOGIN DETAILS & PROJECT INFO.txt` (340 octets) contenait :

```
Email   : admin@mail.com
Password: Password@123
```

Il était présent dans : `admin/inc/`, `admin/img/`, `admin/assets/uploads/`, `style/admin/inc/`, `payment/`, `boutique/style/admin/inc/`, `boutique/admin_fin/style/admin/inc/`, `boutique/admin_fin/assets/uploads/`, `nouru_/app/src/uploads/`, et trois emplacements dans `boutique - Copie/`.

Chaque copie était téléchargeable par n'importe qui, et le mot de passe est celui livré avec le script commercial — donc connu de tous ses acheteurs.
→ ✔️ Les 12 fichiers supprimés · ⚠️ **Changer le mot de passe admin reste à faire** : supprimer le fichier n'invalide pas un mot de passe déjà divulgué.

**C3. Clé privée de compte de service Firebase en clair**
`nouru_/app/google-services-key.json` contient un bloc `"private_key": "-----BEGIN PRIVATE KEY-----..."` pour `firebase-adminsdk-fbsvc@nouru-d6715.iam.gserviceaccount.com`. Cette clé donne un accès administrateur au projet Firebase (notifications, données, règles).
→ **Révoquer la clé dans la console Google Cloud, en générer une nouvelle, la stocker hors dépôt.** Une clé exposée est compromise, même si le fichier est retiré ensuite.

**C4. Sauvegardes complètes de la base dans l'arborescence web**
`nouru_/app/backups/mysql/` : `nouru-20260812-182639.sql` (41,5 Mo), `nouru-20260812-182843.sql` (41,5 Mo), `nouru-20260707-143636.sql` (6,8 Mo). Si `nouru_` est servi par le serveur web, ce sont les données clients complètes en téléchargement direct.
→ Déplacer hors de la racine web, chiffrer, et retirer du dépôt.

**C5. MySQL `root` sans mot de passe, en dur dans tout le code**
`function/function.php` :
```php
$dsn = 'mysql:dbname=kimrah;host=localhost';
$user = 'root';
$password = '';
```
Même chose dans `style/admin/inc/config.php` (`$dbuser='root'; $dbpass='';`), dans `config.ini` du moteur Python, et dans **47 fichiers PHP** qui instancient leur propre `new PDO(...)`.
→ Mot de passe fort sur MySQL, compte applicatif dédié aux privilèges limités (pas `root`), lecture depuis un `.env` — le mécanisme existe déjà dans `nouru_/app/api_php/_security_bootstrap.php`, il suffit de le généraliser.

**C6. Injection SQL — `livekite/accept_request.php`**
```php
$session_id = $_POST['session_id'] ?? null;
...
$result = $db->query("SELECT * FROM tbl_live_sessions WHERE session_id=$session_id");
```
Valeur `POST` injectée sans échappement ni cast. Deux autres requêtes du même fichier propagent `$live_id`, `$client_id` et `$session_id` de la même manière.

**C7. Injection SQL — `boutique/admin_fin/message.php:64`**
```php
$msg = $pdo->prepare('SELECT DISTINCT `boutique_id`,`cust_id` FROM `tbl_customer_message_privee`
                      WHERE cust_id="'.$_GET['id'].'" OR boutique_id="'.$_GET['id'].'" ...');
```
`prepare()` est utilisé, mais la valeur est concaténée dans la chaîne au lieu d'être passée en paramètre — la protection est nulle.

**C8. Injection de commande système — `search_by_image_ai.php:200`**
```php
$text = addslashes($text);
$command = 'python "' . $pythonScript . '" "' . $text . '" 2>&1';
$output = shell_exec($command);
```
`addslashes()` protège les chaînes SQL, **pas** le shell : `$(...)`, les accents graves et `;` passent intacts. Le texte vient de `analyzeDescriptionWithAI()`, alimenté par une saisie utilisateur.
→ Remplacer par `escapeshellarg()` — ou mieux, par un appel HTTP à l'API FastAPI (§4.4).

**C9. Endpoints sensibles sans authentification**

`admin/subscriber-csv.php` — 15 lignes, aucun contrôle de session, exporte la liste complète des abonnés :
```php
include 'inc/config.php';
header('Content-Disposition: attachment; filename=subscriber_list.csv');
$statement = $pdo->prepare("SELECT * FROM tbl_subscriber WHERE subs_active=1");
```
Fuite de données personnelles accessible par simple appel d'URL.

`boutique/admin_fin/get_clients.php` — référence directe non contrôlée (IDOR) : `?id=` détermine la boutique, sans vérifier que le visiteur en est le propriétaire. Renvoie la liste des clients, leurs derniers messages et leurs photos, pour **n'importe quelle** boutique.

Sur `boutique/admin_fin/` (145 fichiers), 13 n'ont ni contrôle de session ni inclusion de header d'authentification ; sur `admin/` (78 fichiers), 7 sont dans ce cas. Une revue endpoint par endpoint est nécessaire.

### 3.2 Élevé

**E1. Mots de passe administrateur en `md5()` non salé** — `admin/login.php:30` : `if( $row_password != md5($password) )`. MD5 est cassé pour cet usage ; des tables arc-en-ciel couvrent la quasi-totalité des mots de passe courants. Un fallback MD5 subsiste aussi côté client dans `ajax_login_customer.php` (`hash_equals($stored, md5($password))`), avec support `password_verify()` pour les comptes récents — la migration est engagée mais inachevée.

**E2. CORS ouvert à tous** — `header('Access-Control-Allow-Origin: *')` dans **51 fichiers**, dont `ajax_login_customer.php`, `ajax_update_profile.php`, `upload_media.php`, `ajax_products_admin.php`. Combiné à l'authentification par session, cela ouvre la porte à des requêtes inter-origines non désirées.

**E3. Identifiant de session piloté par l'en-tête client** — **75 fichiers** contiennent :
```php
$sid = $headers['X-Session-Id'] ?? ...;
if (preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) session_id($sid);
```
Le client choisit son propre identifiant de session. Combiné à C-ORS `*`, c'est une fixation de session : un attaquant impose un identifiant qu'il connaît, puis attend qu'une victime s'authentifie dessus.
→ Pour le mobile, préférer un jeton Bearer signé et à durée de vie limitée.

**E4. XSS — 58 sorties non échappées** de `$_GET`/`$_POST`. Exemples : `admin/faq-add.php:94`, `admin/slider-add.php:129-147`, `boutique/admin_fin/header_.php:67`, `api/endpoints/php/slider.php:8`. Le pattern dominant est le repopulage de formulaire (`value="<?php echo $_POST['title']; ?>"`) et la propagation de paramètres dans des liens. Une fonction d'échappement `e()` existe pourtant déjà dans `function/function.php`.

**E5. ~104 fichiers de test, debug et diagnostic accessibles publiquement** — `test_*.php`, `debug_*.php`, `diagnostic_*.php`, `check_*.php`, `verifier_*.ps1`. Plusieurs sont directement exploitables : `test_php_python.php` exécute `shell_exec('python --version')` et affiche la sortie ; `check_tables.php`, `livekite/check_tables.php` et `live/check_livekit_db.php` révèlent le schéma via `SHOW TABLES` / `DESCRIBE $table` ; `diagnostic_complet.html` (24 Ko) documente l'infrastructure.

**E6. Affichage des erreurs activé** — `style/admin/inc/config.php` : `error_reporting(E_ALL)` + `ini_set('error_reporting', E_ALL)`, et en cas d'échec de connexion : `die("Erreur de connexion à la base de données : " . $e->getMessage())` — ce qui expose hôte, base et utilisateur. 12 fichiers activent `display_errors`.

### 3.3 Moyen

- **`generate-token.php` — secrets LiveKit de démonstration, et ils sont actifs.** `$apiKey = "mykey"; $apiSecret = "my_super_long_secret_key_1234567890_ABCDEF";` (lignes 6-7). Ce n'est pas du code mort : les deux valeurs sont consommées dans le même fichier — `'iss' => $apiKey` (l. 13) puis `JWT::encode($payload, $apiSecret, 'HS256')` (l. 25). Quiconque lit ce secret peut forger un jeton d'accès à n'importe quelle salle live. **À traiter en P0** si ce fichier est déployé.
- **Uploads legacy validés sur l'extension seule** — `admin/product-add.php`, `boutique/admin_fin/product-add.php` : comparaison littérale sur `jpg|png|jpeg|gif`, sans vérification du type MIME ni du contenu, et sensible à la casse. Le nom de dossier `$get_boutique` est interpolé dans `mkdir()` sans validation.
- **15 fichiers avec `error_reporting(0)`** — dont `autocomplete_ai.php` : les erreurs sont masquées au lieu d'être journalisées, ce qui rend les incidents invisibles.
- **API Python exposée sur toutes les interfaces** — `config.ini` : `host = 0.0.0.0`, `reload = true`, `allow_origins = *`. Le rechargement automatique est un réglage de développement.
- **`shell_exec` / `exec` dans 30 emplacements** — la majorité utilise correctement `escapeshellarg()` (`RE.php`, `X.php`, `avant.php`, `boutique/get_products.php`, `autocomplete_ai.php`) ; l'exception est C8. Reste que déclencher un processus Python par requête HTTP est un vecteur de déni de service.

---

## 4. Architecture et dette technique

### 4.1 Aucun historique de version exploitable
Un dépôt git a bien été initialisé — `.git/HEAD` pointe sur `refs/heads/main`, `.git/config` est présent (`filemode = false`, `ignorecase = true` : un `git init` sous Windows), et **6 376 objets** ont été écrits dans `.git/objects` (258 répertoires de fanout). Mais `refs/heads/` est **vide**, il n'y a ni `.git/index` ni `.git/logs` : **zéro commit**. L'indexation a eu lieu, la validation jamais. Les 6 376 objets sont orphelins — récupérables par `git fsck --lost-found`, mais sans arborescence ni message.

> Les fichiers `.git/HEAD` et `.git/config` sont horodatés au **9 septembre 2026 à 07:57**, soit peu avant cet audit. L'origine de cette initialisation n'a pas pu être établie ; elle est en tout état de cause postérieure au développement, et ne constitue pas un historique.

Pas de `.gitignore` non plus (seul un `.gitignore_analytics` de 134 octets, qui ne couvre que `logs/`).

Conséquence directe, la sauvegarde se fait à la main : **`boutique - Copie/`** — 2 119 fichiers, 130,5 Mo, sous-ensemble strict de `boutique/` (4 212 fichiers sur 4 420, identiques au contenu sur l'échantillon vérifié). C'est le symptôme, pas la cause.

Sans historique : impossible de savoir qui a changé quoi, impossible de revenir en arrière, impossible de relire une modification avant mise en production. **C'est le point le plus structurant de cet audit**, parce qu'il conditionne la faisabilité de tous les autres chantiers.

### 4.2 Triple duplication divergente de l'API mobile
Les mêmes endpoints existent en trois exemplaires, **tous différents** :

| Endpoint | racine | `api/endpoints/php/` | `nouru_/app/api_php/` |
|---|---|---|---|
| `ajax_login_customer.php` | 4 931 o | 4 944 o | 5 381 o |
| `ajax_get_profile.php` | 2 298 o | 2 627 o | **59 125 o** |
| `ajax_live_admin.php` | 13 080 o | 13 093 o | 13 143 o |
| `ajax_products_admin.php` | 12 062 o | 15 901 o | 17 164 o |

Chaque correctif doit être appliqué trois fois, et l'écart de 2 Ko à 59 Ko sur `ajax_get_profile.php` montre que la synchronisation est déjà perdue. Le document `RESTRUCTURATION_API_ENDPOINTS.md` indique qu'une réorganisation a été entamée sans que les anciennes copies soient retirées.

### 4.3 Familles de variantes non arbitrées
Le versionnage par duplication de fichier est systématique :

| Famille | Variantes | Poids cumulé |
|---|---|---|
| Recherche (racine) | `recherche.php` (48 Ko), `recherche_fixed.php` (82 Ko), `recherche_pro.php` (74 Ko), `recherche_intelligent.php` (13 Ko) | **217 Ko** |
| En-têtes (`partials/`) | `headers.php` (59 Ko), `headers_.php` (115 Ko), `headers__.php` (81 Ko) | **255 Ko** |
| Filtre boutique | `ajax_filtre_boutique.php`, `_5.php`, `_premium4.php` | 24 Ko |
| Panneau fidélité (`inc/`) | `coupons_loyalty_panel.php`, `_v2.php`, `_final.php` | 13 Ko |

S'y ajoutent des noms qui ne disent plus rien : `1.php`, `X.php`, `RE.php`, `r.php`, `avant.php`, `fonctionnel.php`, `analyse-productààààààà.py`, `boutique/views/d.php` (109 Ko), et 5 endpoints de recherche par image concurrents. Aucun moyen de savoir lequel est servi en production sans lire les liens.

**60 fichiers sont vides (0 octet)** et pourtant inclus dans l'arborescence — dont `live/start_live.php`, `livekite/send_event.php`, `livekite/get_active_interventions.php`, `ajax_load_reviews.php`, `get_contacts.php`.

### 4.4 Couplage PHP → Python par le shell
17 appels `shell_exec` / 13 `exec` lancent un interpréteur Python par requête HTTP :
```php
$cmd = escapeshellcmd("py recommandation_boutique.py $id_boutique $cust_id");
$output = shell_exec($cmd);
```
Chaque appel paie le démarrage de Python et le chargement des modèles. Or **une API FastAPI existe déjà** dans le projet (`api_search_v2.py`, `config.ini` → port 8000) et résout exactement ce problème : modèles chargés une fois, réponse en HTTP. Les scripts `LANCER_API_V2.bat`, `TUER_PYTHON.bat`, `STOP_PYTHON.bat`, `reparer_tout.bat`, `POURQUOI_ERREUR_PERSISTE.txt` et `URGENT_LIRE.txt` racontent d'ailleurs le coût opérationnel de cette architecture.

### 4.5 Pas de socle applicatif
Ni framework, ni routeur, ni autoloader. Composer est présent mais ne sert qu'à `firebase/php-jwt` pour LiveKit. Le point d'entrée illustre le motif général :
```php
<?php
include('function/function.php');
require('views/index.views.php');
```
Résultat : **142 scripts PHP à la racine**, chacun son propre `include` de config, sa propre connexion PDO, son propre échappement. Une modification transversale (échappement, CORS, en-têtes de sécurité, journalisation) doit être répétée fichier par fichier.

Les fichiers monolithiques suivent :

| Fichier | Taille |
|---|---|
| `live/index.php` | 496 Ko |
| `views/index.views.php` | 275 Ko |
| `views/cart.views.php` | 273 Ko |
| `boutique/partials/headers_ex.php` | 249 Ko |
| `boutique/admin_fin/index.php` | 173 Ko |
| `nouru_/app/api_php/api_mobile_orders.php` | 134 Ko |
| `ajax_autocomplete_smart.php` | 111 Ko |

Un fichier de 496 Ko n'est ni relisible, ni testable, ni modifiable à plusieurs.

### 4.6 Documentation abondante mais dispersée
**156 fichiers Markdown**, dont 56 à la racine : `README_FINAL.md`, `RESUME_FINAL.md`, `RECAPITULATIF_COMPLET.md`, `EXECUTIVE_SUMMARY.md`, `SOLUTION_FINALE_MAGASIN.md`, `GUIDE_DEPANNAGE.md` **et** `GUIDE_DEPANNAGE.txt`, `ULTRA_SIMPLE.md`, `URGENT_LIRE.txt`… Cinq fichiers différents portent un titre de type « résumé final ». Le projet a de la documentation mais pas de référence : impossible de savoir laquelle est à jour.

À noter : des audits antérieurs existent déjà — `logs/18-audit-complet-deploiement-2026-07-17.md` (19 Ko), `nouru_/app/AUDIT_COMPLET_NOURU_APP.md`, `nouru_/app/AUDIT_NOURU_2026-05-25.md`, `nouru_/app/AUDIT_DEPLOIEMENT.md`. Il serait utile de vérifier ce qui a déjà été recommandé et ce qui a été appliqué.

---

## 5. Base de données, performance, exploitation

### 5.1 Schéma
**113 tables `tbl_*`** référencées dans le code PHP. Les plus sollicitées : `tbl_product` (162 fichiers), `tbl_boutiques` (142), `tbl_customer` (103), `tbl_top_category` (71), `tbl_order` (53), `tbl_payment` (47).

Une refonte de la taxonomie est **en cours et inachevée** : le modèle historique à trois niveaux fixes (`tbl_top_category` / `tbl_mid_category` / `tbl_end_category`, 188 références cumulées) coexiste avec un modèle en arbre (`categories_tree_schema.sql`, `categories_seed.sql`, `install_categories_full.sql`, `type_boutique_v2.sql`). Les deux modèles vivent en parallèle, ce qui est un risque d'incohérence de données.

### 5.2 Migrations sans outil
Les changements de schéma sont éparpillés sur quatre emplacements et deux conventions de nommage :

- **17 fichiers `.sql` à la racine** — `add_page_column.sql`, `add_video_column.sql`, `add_recommande_column.sql`, `upgrade_tables.sql` **et** `upgrade_tables_simple.sql`, `optimize_indexes.sql`, `optimize_analytics_indexes.sql`…
- **`sql/`** — 9 fichiers, dont deux datés (`2026_06_11_nouru_affiliation_wallet.sql`, `2026_06_12_affiliation_messaging_upgrade.sql`)
- **`migrations/`** — 1 seul fichier (`20260119_add_active_to_live_product_variants.sql`)
- **`nouru_/app/scripts/`** — 8 scripts PHP de migration + un sous-dossier `migrations`

Aucune table de suivi, aucun ordre d'application garanti, aucune idempotence. Impossible de savoir quel script a déjà tourné sur quel environnement — donc impossible de reconstruire une base propre de façon fiable.

### 5.3 Requêtes
- **188 fichiers** contiennent une requête SQL à l'intérieur d'une boucle (motif N+1 probable) — notamment `admin/shipping-cost.php`, `admin/product-edit.php`, `admin/load_category_tree.php`. Chaque produit affiché déclenche des requêtes supplémentaires.
- **229 fichiers sur 694** utilisent `SELECT *`, y compris sur `tbl_customer` (qui contient les mots de passe) et sur des tables larges. Coût réseau inutile et risque de fuite de colonnes sensibles dans les réponses JSON.
- Long-polling bloquant : `get_notify_longpoll.php` et `ajax_dashboard_coupons_loyalty_sse.php` utilisent `sleep()`, ce qui immobilise un worker PHP et un verrou de session par client connecté. Un serveur WebSocket existe déjà dans le projet (`ws-server/`, `live/ws_server/`) et serait le bon support.

Point positif : un vrai travail d'indexation a été fait (`create_indexes.php` 10 Ko, `optimize_indexes.sql`, `optimize_analytics_indexes.sql`, `optimize_user_category_stats.sql`, `cron_update_user_category_stats_optimized.php`), documenté dans `SOLUTION_TIMEOUT.md` et `README_OPTIMIZATIONS.md`.

### 5.4 Poids et fichiers qui n'ont rien à faire là

| Élément | Poids | Problème |
|---|---|---|
| `nouru_/app/ai_services/.cache/` (modèle CLIP) | 577 Mo × 2 | Cache de modèle téléchargeable, à ne pas conserver |
| `IP2LOCATION-LITE-DB11.CSV` | **335,7 Mo** | Base de géolocalisation en CSV dans la racine web |
| `IP2LOCATION-LITE-DB11.CSV.zip` | 47,8 Mo | L'archive du fichier précédent, en double |
| `nouru_/app/android/app/build/` | ~700 Mo | Artefacts de build Android (`.so`, `.o`, `.apk`) |
| `app-debug.apk` | 123,8 Mo | APK de debug versionné |
| `nouru_/app/backups/mysql/*.sql` | 89,8 Mo | Dumps de base (voir C4) |
| `rustup-init.exe` | 13,5 Mo | Installateur Rust — sans lien avec le projet |
| `livekit-client.js` | 477 Ko | Bibliothèque vendorisée à la racine |

`ip_geo_lookup.php` lit vraisemblablement le CSV de 335 Mo à chaque requête : à charger en table MySQL indexée, ou à remplacer par un service.

### 5.5 Journaux sans rotation
`analytics_debug.log` **2,9 Mo**, `live_events.log` 567 Ko, plus `activity_debug.log`, `activity_requests.log`, et une copie de `analytics_debug.log` (3,9 Mo) dans `style/admin/inc/`. `nouru_/app/` accumule ses propres journaux (`expo-web.err.log`, `metro-smart-home.log`, `realtime-test.out.log`…). Croissance non bornée, aucune purge — `cron_cleanup_old_analytics.php` ne traite que la base, pas les fichiers.

### 5.6 Tâches planifiées dupliquées
`cron/cron_update_user_category_stats.php` **et** `cron_update_user_category_stats.php` à la racine **et** `cron_update_user_category_stats_optimized.php` ; `cron_cleanup_expired_offers.php` **et** `cron_cleanup_offers.php`. Rien n'indique lesquels sont réellement planifiés (`CRON_SETUP_ANALYTICS.md` documente la mise en place mais pas l'état courant). Risque de double exécution ou de tâche silencieusement inactive.

---

## 6. Ce qui va bien

Il serait faux de conclure que le projet est mal fait. Il est **inégal** : les parties récentes sont nettement au-dessus des anciennes, ce qui indique une montée en compétence réelle.

1. **Requêtes préparées largement adoptées** — 3 016 `->prepare()` contre 220 `->query()`, ratio de 93 %. L'immense majorité du code est protégée contre l'injection SQL ; les cas résiduels (C6, C7) sont des exceptions, pas la norme.

2. **`nouru_/app/api_php/_security_bootstrap.php` est du bon travail** — `declare(strict_types=1)`, chargement `.env` avec recherche multi-chemins, `nouru_env()`, distinction production/développement, normalisation d'origine et **allowlist CORS explicite** (`nouru_is_allowed_origin`), tolérance aux hôtes privés réservée au développement. **C'est le modèle à généraliser à tout le projet.**

3. **`upload_media.php` est correctement écrit** — whitelist MIME explicite (7 types image, 5 types vidéo), plafonds distincts (8 Mo / 80 Mo), contrôle de session avant traitement, rangement par boutique, réponse JSON structurée. À comparer avec C1 : le savoir-faire est là, c'est le vieux code qui n'en bénéficie pas. *Réserve : ce fichier partage avec le reste du code mobile le motif `X-Session-Id` signalé en E3 et le CORS `*` signalé en E2 — le traitement de l'upload est bon, la façon d'établir l'identité reste à corriger.*

4. **Paiement bien architecturé côté NOURU** — passerelles isolées (`MaxiCashGateway.php`, `FlutterwaveGateway.php`), séparation `prepare_payment` / `payment_notify` / `payment_success` / `payment_cancel` / `payment_decline`, secrets par variables d'environnement, aucun identifiant trouvé en clair, migrations dédiées (`migrate-payment-amount-decimal.php`, `migrate-legal-refunds.php`, `migrate-commerce-guardrails.php`).

5. **`ajax_login_customer.php` gère proprement la transition de hachage** — détection du format (`^\$2y\$|^\$2a\$|^\$argon2`), `password_verify()` pour les comptes modernes, `hash_equals()` pour éviter les attaques temporelles sur le fallback, validation d'email, messages d'erreur maîtrisés, journalisation via `error_log`.

6. **Performance prise au sérieux** — indexation documentée, cache fichier avec invalidation sur date de publication (`X.php`), embeddings pré-calculés, `cron_update_user_category_stats_optimized.php`, `ACTUALISATION_TEMPS_REEL.md` et `OPTIMISATIONS_FLUIDITE.md`.

7. **Fonctionnellement, le périmètre est impressionnant** — marketplace multi-vendeurs, recherche sémantique texte et image, live commerce avec interventions spectateurs, fidélité et coupons, affiliation et portefeuille, notifications push, application mobile, plusieurs moyens de paiement locaux. Pour une équipe réduite, c'est un volume considérable.

8. **Réflexe de documentation** — 156 fichiers Markdown, dont plusieurs auto-audits (`AUDIT_COMPLET_NOURU_APP.md`, `logs/18-audit-complet-deploiement-2026-07-17.md`). Mal rangé, mais l'habitude d'écrire est acquise — c'est plus facile à corriger que son absence.

---

## 7. Plan d'action priorisé

### P0 — Aujourd'hui (quelques heures)
Tant que ces points ne sont pas traités, une mise en production est une prise de risque disproportionnée.

1. **Supprimer** `boutique/bb/nv/n/css/jquery.uploadify-v2.1.4/` en entier *(C1)*
2. **Supprimer** les deux `01 LOGIN DETAILS & PROJECT INFO.txt` (`style/admin/inc/`, `payment/`) et **changer le mot de passe admin** *(C2)*
3. **Révoquer** la clé Firebase, la regénérer, sortir `google-services-key.json` du dépôt *(C3)*
4. **Déplacer** `nouru_/app/backups/mysql/` hors de la racine web *(C4)*
5. **Mot de passe MySQL** + compte applicatif non-`root` *(C5)*
6. **Corriger** `livekite/accept_request.php`, `boutique/admin_fin/message.php` (requêtes paramétrées) et `search_by_image_ai.php:200` (`escapeshellarg`) *(C6, C7, C8)*
7. **Bloquer** les ~104 fichiers `test_*` / `debug_*` / `diagnostic_*` / `check_*` — un `.htaccess` de refus en attendant leur suppression *(E5)*
8. **`display_errors = Off`** en production, message d'erreur générique dans le `catch` de `config.php` *(E6)*
9. **Remplacer les secrets LiveKit de `generate-token.php`** — ils sont réellement utilisés pour signer les jetons *(§3.3)*

### P1 — Deux semaines
10. **Terminer la mise sous git** : `.gitignore` réel (`node_modules/`, `.venv/`, `.cache/`, `vendor/`, `backups/`, `build/`, `*.log`, `*.apk`, `*.so`, dumps `*.sql`, `IP2LOCATION*`, `rustup-init.exe`), puis **premier commit** sur l'état courant — le dépôt actuel n'en a aucun. Ensuite seulement, **supprimer `boutique - Copie/`** *(§4.1)*
11. **Authentification et contrôle d'ownership** sur `admin/subscriber-csv.php`, `boutique/admin_fin/get_clients.php`, et revue des 20 fichiers d'administration sans contrôle de session *(C9)*
12. **`password_hash()` partout**, suppression du fallback `md5`, réinitialisation forcée des mots de passe administrateurs *(E1)*
13. **CORS et sessions** : généraliser `_security_bootstrap.php` (allowlist d'origines), remplacer `session_id($sid)` par un jeton Bearer signé pour le mobile *(E2, E3)*
14. **Échapper les 58 sorties XSS** — la fonction `e()` existe déjà *(E4)*

### P2 — Un à deux mois
15. **Une seule API mobile** : `nouru_/app/api_php/` comme source unique, suppression des copies racine et `api/endpoints/php/` après diff et report des correctifs *(§4.2)*
16. **Une variante par famille** : arbitrer entre `recherche*.php`, `headers*.php`, `ajax_filtre_boutique*`, `coupons_loyalty_panel*`, supprimer le reste, supprimer les 60 fichiers vides et renommer `1.php`, `X.php`, `RE.php`, `r.php` *(§4.3)*
17. **Remplacer `shell_exec` Python par des appels HTTP** à l'API FastAPI existante *(§4.4)*
18. **Un outil de migration** — Phinx, ou un dossier `migrations/` numéroté avec table de suivi ; consolider les 4 emplacements actuels *(§5.2)*
19. **Rotation des journaux** et purge des dumps, artefacts de build et caches de modèles *(§5.4, §5.5)*
20. **Sortir `IP2LOCATION` de la racine web** : charger en table MySQL indexée, supprimer le CSV et son zip *(§5.4)*
21. **Clarifier les tâches planifiées** : une version par tâche, documenter la planification réelle *(§5.6)*

### P3 — Un trimestre
22. **Front controller + autoload Composer** : point d'entrée unique, config centralisée, connexion PDO unique, séparation logique/présentation. Les 142 scripts racine deviennent des contrôleurs *(§4.5)*
23. **Découper les monolithes** — `live/index.php` (496 Ko), `views/index.views.php` (275 Ko), `views/cart.views.php` (273 Ko), `boutique/partials/headers_ex.php` (249 Ko)
24. **Finir la migration de taxonomie** : basculer sur le modèle en arbre, retirer `tbl_top/mid/end_category` *(§5.1)*
25. **Corriger les N+1** en priorité sur les pages produit, panier et back-office vendeur *(§5.3)*
26. **Consolider la documentation** : un `docs/` indexé, une source de vérité par sujet, archivage du reste *(§4.6)*
27. **Mettre à jour la version de PHP** et vérifier la compatibilité du code hérité de PHP 5.6/7.4 *(§2.1)*

---

## 8. Limites de cet audit

- **Analyse statique uniquement.** Aucune exécution, aucun test d'intrusion, aucune connexion à la base. Les vulnérabilités décrites sont établies par lecture du code ; leur exploitabilité réelle dépend de la configuration du serveur (règles `.htaccess`, `open_basedir`, ce qui est réellement exposé sous la racine web).
- **Le périmètre servi par le serveur web n'est pas connu.** Si `nouru_/` ou `boutique/bb/` ne sont pas accessibles publiquement, la gravité de C1, C3 et C4 baisse — mais ces fichiers restent à retirer du dépôt.
- **Les motifs N+1 sont détectés heuristiquement** (requête à moins de 25 lignes après une ouverture de boucle) : les 188 fichiers sont des candidats à vérifier, pas des défauts confirmés.
- **Dossiers exclus du décompte** : `.git`, `vendor`, `node_modules`, `.venv`, `__pycache__`, `.expo`, `uploads`, `images`, `cache`, `tmp`. Le volume réel sur disque est donc supérieur à 3,92 Go.
- **Non couvert** : configuration serveur (Apache/nginx, PHP, MySQL), sécurité réseau, sauvegardes effectives, code JavaScript côté client (487 000 lignes, majoritairement des bibliothèques tierces), qualité fonctionnelle de l'application mobile.
- **Non vérifié** : les recommandations des audits antérieurs déjà présents dans le dépôt (`logs/18-audit-complet-deploiement-2026-07-17.md` 19 Ko, `nouru_/app/AUDIT_COMPLET_NOURU_APP.md` 40 Ko, `AUDIT_NOURU_2026-05-25.md`, `AUDIT_DEPLOIEMENT.md`). Un recoupement éviterait de refaire un travail déjà fait.
- **Agrégats non recontrôlés** : les nombres de fichiers vides (60), de fichiers `test_`/`debug_`/`diagnostic_` (~104), de tables `tbl_*` (113) et le ratio `prepare`/`query` (3 016 / 220) proviennent d'un comptage automatisé unique. Un échantillon a été revérifié fichier par fichier et s'est révélé exact ; les totaux eux-mêmes n'ont pas été recomptés indépendamment.
- **L'origine du dépôt git initialisé le jour de l'audit** n'a pas pu être établie (§4.1). Cela ne change rien à la conclusion — il n'existe aucun commit — mais mérite d'être vérifié avant diffusion du rapport.

---

*Rapport généré le 9 septembre 2026. Les chiffres de volumétrie sont issus d'un inventaire complet de l'arborescence ; les extraits de code sont cités avec leur chemin et, quand c'est pertinent, leur numéro de ligne, pour permettre la vérification.*
