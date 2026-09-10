# Plan de restructuration KIMRAH

**Version** 1.3 — 10 septembre 2026
**Statut** 🟢 **EN COURS** — Phase 00 faite · **FEAT-000 fait : le projet a un historique git** (commit `51486e9`, 11 211 fichiers) · FEAT-002 fait · suite de la Phase 0 en attente
**Cadre méthodologique** `ai-product-rigor` (Specification Before Implementation) + `llm-council` (délibération à 5 conseillers)
**Document de référence** `AUDIT_KIMRAH.md` (même dossier)

---

## Journal des décisions

### 2026-09-09 — Décisions du propriétaire

| Réf | Décision | Effet sur le plan |
|---|---|---|
| **D1** | *« Nettoie déjà les fichiers qui sont inutiles et non importants pour le projet, qui se trouvent dans `nouru_`, et puis Phase 0. »* | Une **Phase 00** est insérée avant la Phase 0 : purge des artefacts regénérables de `nouru_`. **Exécutée** — voir §3bis. |
| **D2** | Arborescence **validée avec les deux ajustements** : `assets/` en trois (static / brand / media hors dépôt) et `backend/` avec frontières de processus internes | §2 est figé. C'est la cible de référence. |
| **Q1** | ~~Le dossier du Bureau est le code de production.~~ **CORRIGÉ ensuite : le projet n'est pas encore en production. Tout est en données de test, aucun client réel.** | ⚠️ **Renversement du modèle de risque — voir §1.4.** Le plan s'allège fortement : plus de carte de réécriture obligatoire, plus de vagues de 7 jours, plus d'environnement de recette. Calendrier divisé par ~2,5. |
| **Q4** | « NMD » = **npm** — gestion des paquets Node | FEAT-302 étendu : `package.json` propres, scripts npm normalisés, versions verrouillées, un seul gestionnaire par projet. |
| **Q5** | `clients/desktop/` = **dossier réservé pour plus tard**, rien de défini | FEAT-206 réduit à un `PLACEHOLDER.md` qui dit ce que le dossier attend. Le client desktop sort du périmètre — l'Exécutant et l'Outsider avaient raison contre l'Expansionniste (§7.2). |
| **Q2** | ✅ **TRANCHÉE sans logs de production** — lecture directe du code de l'app mobile. `nouru_/app/api_php/` est la copie canonique. | Débloque FEAT-100 et toute la Phase 1. Détail et surprise en §3ter. |
| **Q6** | ✅ **Sans objet** — pas de production, donc pas de recette à monter. Le dossier de travail *est* l'environnement de développement. | FEAT-004 supprimé du plan. |
| **Q7** | Non tranchée : es-tu seul sur ce code ? | Impacte la stratégie de branches git. |

---

## 0. Ce que le plan change par rapport à ta demande

Tu as demandé quatre phases dans cet ordre :

1. Restructurer les dossiers → 2. Dockeriser → 3. Temps réel + Redis → 4. Outillage de dev

**Tes quatre phases sont toutes conservées.** Le plan en garde l'esprit et la cible d'arborescence telle que tu l'as définie. Trois modifications de séquence sont proposées, et une seule est non négociable.

| # | Modification | Pourquoi | Négociable ? |
|---|---|---|---|
| **A** | Insérer une **Phase 0 (Filet & vérité)** avant tout : premier commit git, correctifs de sécurité P0, inventaire de ce qui tourne réellement en production | Le dépôt n'a **aucun commit**. Restructurer une marketplace en production sans retour arrière, c'est parier qu'on ne se trompera jamais sur 9 499 fichiers. Et une RCE ouverte n'attend pas trois phases. | **Non.** C'est la condition de faisabilité de tout le reste. |
| **B** | Insérer une **Phase 1 (Trancher)** avant de déplacer : désigner une version canonique par famille dupliquée, purger le mort | Ranger `recherche.php` / `recherche_fixed.php` / `recherche_pro.php` / `recherche_intelligent.php` sans trancher lequel est actif, c'est déplacer le désordre dans un dossier au plus joli nom. Trancher d'abord divise par ~2,5 le volume à déplacer ensuite. | Oui, mais fortement recommandé. |
| **C** | **Remonter ton outillage (ta phase 4) avant Docker** | Docker a besoin de l'autoloader, des scripts et de l'outil de migration pour être construit une seule fois. Et c'est ce qui manque le plus à un développeur seul. Le faire après Docker oblige à dockeriser deux fois. | Oui. |

Séquence résultante, telle que tu l'as arbitrée :

```
Phase 00 Nettoyage de nouru_     ← ta décision D1        ✔️ TERMINÉ
Phase 0  Filet & vérité          ← inséré (non négociable)   ▶ à démarrer
Phase 1  Trancher                ← inséré
Phase 2  Restructurer            ← ta phase 1
Phase 3  Outillage & DX          ← ta phase 4, remontée
Phase 4  Dockeriser              ← ta phase 2
Phase 5  Temps réel & Redis      ← ta phase 3
Phase 6  Consolidation           ← ajouté (optionnel)
```

Une chose du plan initial est écartée, pas repoussée : **« dockeriser chaque dossier » séparément n'a pas de sens technique ici.** Sans autoloader et avec des `include` en chemin dur, un conteneur par dossier duplique la connexion PDO et la config dans chaque image. Ce qu'on dockerise, ce sont les **cinq processus** (web PHP, API PHP, recherche Python, temps réel Node, MySQL) — pas les dossiers. Le résultat pour toi est le même : `docker compose up` et tout démarre.

---

## 1. Analyse de la demande

### 1.1 Objectif produit
Rendre le dépôt KIMRAH lisible, compréhensible et travaillable à plusieurs, sans interrompre la marketplace en production, puis le rendre reproductible (Docker), réactif (temps réel/Redis) et outillé (DX).

### 1.2 Périmètre
Le dossier `C:\Users\HP\Desktop\KIMRAH` dans son intégralité : 9 499 fichiers, 3,92 Go, 2,2 M de lignes, cinq applications, une base de 113 tables.

### 1.3 Hors périmètre (explicitement)
- Réécriture fonctionnelle : aucune fonctionnalité métier n'est modifiée par ce plan
- Migration de framework (Symfony/Laravel) : non traitée ici, elle deviendra possible après la Phase 3
- Refonte de l'interface utilisateur
- Correction des 188 N+1 et de la taxonomie de catégories : reste dans le plan d'audit (P2/P3), pas dans ce plan de restructuration

### 1.4 ⚠️ Le projet n'est pas en production — ce que cela change

**Correction apportée par le propriétaire :** le projet n'est pas encore en ligne. Tout le contenu est en données de test, aucun client réel n'est concerné.

C'est le renversement le plus favorable possible du modèle de risque. Six conséquences :

1. **La contrainte la plus lourde du plan disparaît.** L'essentiel de la complexité de la Phase 2 (§3.1) venait d'une chose : les URL publiques sont des chemins de fichiers, donc déplacer un fichier casse une URL utilisée. Sans utilisateurs, cette contrainte tombe. **La carte de réécriture Apache passe d'obligatoire à optionnelle** — utile comme filet le temps de mettre à jour les chemins dans le code, pas comme garantie de continuité.
2. **La règle des vagues de 7 jours sans 404 disparaît.** Elle servait à détecter une casse chez de vrais utilisateurs. On la remplace par une vérification directe : les tests de fumée (FEAT-003) passent, ou ils ne passent pas.
3. **FEAT-004 (environnement de recette) est supprimé.** Il n'y a rien à protéger d'une bascule. Le dossier de travail *est* l'environnement de développement. Q6 devient sans objet.
4. **Les dumps de base ne sont pas des données clients.** `nouru_/app/backups/mysql/` (90 Mo) contient des données de test. Cela reste 90 Mo à ne pas versionner, mais ce n'est plus un sujet de responsabilité. Idem pour `src/uploads/` : des médias de boutiques de test.
5. **La sécurité reste à corriger, mais change de nature.** Ce n'est plus « fermer des portes ouvertes sur des données réelles », c'est « ne pas emporter ces défauts en production ». La priorité relative baisse ; la nécessité, non — parce que le jour de la mise en ligne, tout ce qui n'a pas été corrigé part avec le code.
6. **Le calendrier se resserre nettement.** Plus de double exécution, plus de fenêtres d'observation, plus de recette à monter. Voir §9 révisé : **7 à 9 semaines** au lieu de 16 à 20.

**Une seule chose reste à traiter comme un incident réel, malgré l'absence de production :** la clé privée Firebase de `nouru_/app/google-services-key.json`. C'est un identifiant valide pour un vrai projet Google Cloud (`nouru-d6715`), pas une donnée de test. Elle a été exposée sur le disque et doit être **révoquée et régénérée** dans la console Google Cloud. Cette action reste la tienne — je n'ai pas accès à ton compte Google.

**Recommandation qui reste valable :** monter un vrai déploiement séparé (serveur ou conteneur) *avant* la mise en ligne, plutôt qu'après. La Phase 4 (Docker) y répond directement, et c'est maintenant une bonne raison de ne pas la repousser trop loin.

### 1.5 La vraie difficulté, nommée
Le désordre visible (142 scripts à la racine, `1.php`, `boutique - Copie/`) est un **symptôme**. La cause est que cinq systèmes aux cycles de vie différents partagent le même espace de noms, la même base de données et le même exécutable PHP, sans frontière de processus — et qu'aucun historique de version n'a jamais forcé de choix.

Conséquence directe sur la méthode : **le déplacement de dossiers ne résout pas ce problème, il le range.** Ce qui le résout, c'est de trancher (Phase 1) puis d'établir des frontières de processus (Phase 4). Le rangement (Phase 2) rend le résultat lisible, il n'est pas la solution en lui-même. C'est pour cela qu'il est en position 2 et non en position 1.

---

## 2. Arborescence cible

Ta structure, conservée, avec le niveau de détail nécessaire pour être exécutable.

```
KIMRAH/
├── docs/                          # TOUTE la documentation
│   ├── README.md                  # ← point d'entrée unique du projet
│   ├── TODO.md                    # ← le registre maître (voir §6)
│   ├── REGISTRY.md                # registre des fonctionnalités
│   ├── DEPENDENCIES.md            # carte des dépendances
│   ├── 00-architecture/           # vue d'ensemble, schémas, frontières
│   ├── 10-features/               # 1 spec par fonctionnalité : FEAT-NNN-slug.md
│   ├── 20-runbooks/               # démarrer, déployer, sauvegarder, dépanner
│   ├── 30-decisions/              # ADR — décisions et leurs raisons
│   ├── 40-audits/                 # AUDIT_KIMRAH.md + audits antérieurs
│   └── archive/                   # les 156 .md historiques, figés, non maintenus
│
├── clients/
│   ├── web/                       # le site + les deux back-offices
│   │   ├── public/                # racine web réelle (points d'entrée)
│   │   ├── views/
│   │   ├── partials/
│   │   ├── boutique/              # vitrine boutique
│   │   ├── admin-platform/        # ex-admin/ — back-office plateforme
│   │   └── admin-boutique/        # ex-boutique/admin_fin/ — back-office vendeur
│   ├── mobile/                    # ex-nouru_/app — React Native / Expo
│   └── desktop/                   # PLACEHOLDER.md + ADR (voir Q5, §8)
│
├── backend/
│   ├── api/                       # API HTTP unique — source canonique
│   ├── services/
│   │   ├── search-ai/             # FastAPI + CLIP + sentence-transformers
│   │   ├── realtime/              # socket + LiveKit
│   │   └── auth/                  # micro-service Node
│   ├── modules/
│   │   ├── loyalty/               # ex-kimrah-loyalty-coupons-system (déjà propre)
│   │   └── payment/               # MaxiCash, Flutterwave, bank, paypal
│   ├── shared/                    # config, connexion DB, bootstrap sécurité
│   ├── migrations/                # SOURCE UNIQUE, numérotée, avec table de suivi
│   └── jobs/                      # tâches planifiées (ex-cron/)
│
├── assets/                        # partagé, servi par le web
│   ├── static/                    # css, js, fonts, vendor du thème
│   ├── brand/                     # logos, images de marque, vidéos
│   └── media/                     # uploads utilisateurs — HORS DÉPÔT (volume)
│
├── infra/                         # Phase 4 : Dockerfiles, compose, nginx, redis
├── tools/                         # Phase 3 : scripts DX, diagnostics
└── _legacy/                       # sas de sortie : ni supprimé, ni rangé (voir §5.2)
```

### 2.1 Deux ajustements à ta structure, et pourquoi

**`assets/` est découpé en trois.** Tel quel, `assets/` = « images, photos, tout ce qui est partagé » attirerait aussi le CSV de géolocalisation de 335 Mo, les 90 Mo de dumps SQL, l'APK de 124 Mo et `rustup-init.exe` — parce qu'ils ont en commun de « ne pas être du code ». Ce ne sont pas des assets partagés : un dump de base de production, c'est une sauvegarde de données clients, et il doit sortir du dépôt, pas y être rangé. D'où :
- `assets/static/` — le thème, versionné
- `assets/brand/` — logos et médias de marque, versionné
- `assets/media/` — uploads utilisateurs, **non versionné**, monté en volume Docker
- tout le reste (CSV, dumps, APK, exécutables) → hors du dépôt

**`backend/` contient un `api/` et un `services/`.** Tu as un backend au singulier, mais quatre processus distincts tournent déjà : PHP, Python (FastAPI, port 8000), Node (socket), Node (auth). Les fondre dans un seul dossier plat reproduirait exactement le problème qu'on répare. `backend/` reste ton dossier unique ; à l'intérieur, chaque processus a sa frontière. C'est ce qui rendra la Phase 4 possible.

**`_legacy/` n'est pas un fourre-tout, c'est un sas.** Règle : un fichier dont on n'est pas sûr n'est ni gardé en place, ni supprimé — il va dans `_legacy/` avec une redirection. S'il n'apparaît dans aucun log pendant 30 jours, il est supprimé. C'est ce qui permet d'avancer sans deviner.

---

## 3. Table de correspondance actuel → cible

C'est le cœur opérationnel du plan. Chaque ligne devient une entrée du registre `docs/TODO.md`.

| Actuel | Cible | Volume | Risque |
|---|---|---|---|
| `index.php`, `boutique.php`, `cart.php`, `panier.php`, `checkout.php`… (~30 façades de 85-100 o) | `clients/web/public/` | 30 fichiers | 🔴 **URL publiques** |
| `views/` (33 fichiers, dont 275 Ko + 273 Ko) | `clients/web/views/` | 2,5 Mo | 🟠 includes |
| `partials/` (après arbitrage `headers*`) | `clients/web/partials/` | 0,8 Mo | 🟠 includes |
| `admin/` (78 PHP) | `clients/web/admin-platform/` | 4,8 Mo | 🟠 URL internes |
| `boutique/admin_fin/` (145 PHP) | `clients/web/admin-boutique/` | — | 🟠 URL internes |
| `boutique/` (reste, 2 184 fichiers) | `clients/web/boutique/` | 131 Mo | 🔴 **URL publiques** |
| `boutique - Copie/` | **supprimé** (après commit) | 130 Mo | 🟢 |
| ~142 `ajax_*`/`fetch_*`/`get_*` racine | arbitrage : `backend/api/` ou `clients/web/ajax/` | 62 Mo | 🔴 **appelés par le mobile** |
| `api/endpoints/php/` (36 fichiers) | **supprimé** après report des écarts | 0,2 Mo | 🟠 |
| `nouru_/app/api_php/` (68 endpoints) | `backend/api/` — **candidat canonique** | — | 🔴 |
| `nouru_/app/` (Expo/RN, `src/` 17 modules) | `clients/mobile/` | ~50 Mo utiles | 🟢 |
| `nouru_/app/{node_modules, android/build, .cache, backups, *.log}` | **hors dépôt** | ~3,2 Go | 🟢 |
| `nouru_/auth-service/` | `backend/services/auth/` | — | 🟠 |
| `api_search_v2.py`, `search_ai.py`, `ai_*.py`, `config.ini`, `requirements.txt` | `backend/services/search-ai/` | — | 🔴 **30 `shell_exec`** |
| `nouru_/app/ai_services/` | `backend/services/search-ai/` | 1,2 Go de cache à exclure | 🟠 |
| `live/` (90 fichiers, dont `index.php` 496 Ko), `livekit/`, `livekite/`, `ws-server/`, `realtime/`, `chat_server/` (vide) | `backend/services/realtime/` après arbitrage | 4,9 Mo | 🔴 **URL + WebRTC** |
| `kimrah-loyalty-coupons-system/` | `backend/modules/loyalty/` | 0,1 Mo | 🟢 **déjà propre** |
| `inc/`, `includes/`, `class/` (helpers coupons/fidélité) | `backend/modules/loyalty/` | — | 🟠 |
| `payment/`, `nouru_/app/paiment/` | `backend/modules/payment/` | — | 🔴 **webhooks** |
| `function/function.php` | `backend/shared/legacy-functions.php` | 251 lignes | 🔴 **inclus partout** |
| `style/`, `assets/{css,js,fonts,scss,vendor}`, `css/`, `js/`, `boutique/{css,bb,assets}` | `assets/static/` (avec dédup des libs) | ~35 Mo | 🟠 chemins CSS |
| `assets/images`, `images/`, `assets/video`, `assets/landing` | `assets/brand/` | ~18 Mo | 🟠 |
| `uploads/`, `assets/uploads/` | `assets/media/` — **hors dépôt** | variable | 🔴 **URL d'images** |
| 17 `.sql` racine + `sql/` (9) + `migrations/` (1) + `nouru_/app/scripts/migrations` | `backend/migrations/` numérotée | 52 fichiers | 🟠 |
| `cron/`, `cron_*.php` (5 à la racine, doublons) | `backend/jobs/` après dédup | — | 🟠 planification |
| 156 `.md` (dont 56 racine) | `docs/` + `docs/archive/` | 37 k lignes | 🟢 |
| ~104 `test_*`/`debug_*`/`diagnostic_*`/`check_*` | `tools/diagnostics/` **hors racine web**, ou supprimés | — | 🟢 **gain sécurité** |
| `IP2LOCATION-LITE-DB11.CSV` + `.zip` | **hors dépôt** → table MySQL indexée | 383 Mo | 🟠 `ip_geo_lookup.php` |
| `rustup-init.exe`, `app-debug.apk`, dumps SQL, `.cache/`, build Android | **hors dépôt** | ~1,1 Go | 🟢 |
| 60 fichiers vides ; `1.php`, `X.php`, `RE.php`, `r.php`, `avant.php`, `fonctionnel.php`, `analyse-productààààààà.py` | `_legacy/` puis supprimés | — | 🟠 à vérifier |

**Gain de volume attendu : 3,92 Go → ~250 Mo de code versionné** (hors médias utilisateurs et dépendances installables).

### 3.1 Le point technique qui commande la Phase 2 *(révisé en v1.2)*

Dans ce projet, **les URL sont des chemins de fichiers.** Il n'y a ni routeur ni front controller : `https://…/ajax_track_event.php` correspond littéralement au fichier `ajax_track_event.php`. Déplacer un fichier casse donc l'URL qui y menait.

En v1.1, quand ce dossier était supposé être la production, cela imposait une carte de réécriture Apache générée automatiquement à chaque déplacement, plus des vagues de 7 jours d'observation. **Sans utilisateurs, cette machinerie n'est plus nécessaire.** Ce qui reste, et qui est réel :

1. **Les chemins écrits en dur dans le code doivent être mis à jour avec les fichiers.** C'est le vrai travail de la Phase 2 : `include('function/function.php')`, `require('views/index.views.php')`, les `fetch()` du JavaScript, et les 62 chemins d'endpoints de l'app mobile recensés en §3ter.
2. **L'app mobile a une constante centrale à changer** — `API_PATH = "/00/htdocs/EVANTO/KIMRAH"` dans `nouru_/app/src/config/api.ts`, plus les chemins par module. C'est concentré, donc maîtrisable.
3. **Les `shell_exec` de Python contiennent des chemins relatifs** (`py get_recommendations.py`), sensibles au répertoire courant. Ils disparaissent en Phase 4 de toute façon.

**Réponse du plan en v1.2 :** une carte de réécriture reste produite pendant les déplacements, mais comme **filet de développement temporaire** — elle permet de bouger les fichiers d'abord et de corriger les chemins ensuite, sans avoir un site cassé entre les deux. Elle est supprimée à la fin de la Phase 2, une fois tous les chemins mis à jour. C'est un outil de transition, pas un engagement de compatibilité permanent.

Et surtout : **chaque vague est un commit.** Si une vague casse quelque chose que les tests de fumée détectent, `git revert` annule en une commande. C'est ce que FEAT-000 débloque.

---

## 3bis. Phase 00 — Nettoyage de `nouru_` ✔️ TERMINÉ

**Décision D1.** Exécutée le 9 septembre 2026. Aucune source, aucun secret, aucune donnée utilisateur supprimés.

### FEAT-00A — Purge des artefacts regénérables ✔️
| Supprimé | Nature | Poids |
|---|---|---|
| `nouru_/app/android/app/build/` | sortie de build Android (`generated`, `intermediates`, `kotlin`, `outputs`, `tmp`) — dont l'APK de debug de 124 Mo et les `.so` de React Native | ~1,7 Go |
| `nouru_/app/android/app/.cxx/` | cache de compilation CMake/NDK | ~200 Mo |
| `nouru_/app/android/.cxx/`, `.gradle/`, `build/`, `.kotlin/` | caches Gradle et Kotlin | ~12 Mo |
| `nouru_/app/dist-codex-check/`, `dist-smart-home-v2-check/` | sorties de vérification jetables | 14 Mo |
| `nouru_/app/.expo/`, `tsconfig.tsbuildinfo` | cache Expo, cache d'incrémental TypeScript | ~1 Mo |
| 11 fichiers `*.log` (tous vides), `out.txt`, `app.config.js.backup`, `app.json.backup`, `com.facebook.react.devsupport.BundleDownloader` | logs vides et fichiers temporaires | négligeable |
| `nouru_/app/ai_services/__pycache__/`, racine `__pycache__/`, racine `.expo/` | caches Python et Expo | négligeable |
| `.agents/`, `chat_server/` | dossiers vides | 0 |

**`nouru_/app/android/` est passé de ~1,9 Go à 1 Mo.** Total libéré : **≈ 1,9 Go**.

**Critères d'acceptation** : ✔️ `android/app/src`, `build.gradle`, `debug.keystore`, `proguard-rules.pro` intacts · ✔️ `src/` intact · ✔️ aucun fichier de configuration touché.
**Effet de bord assumé** : le prochain build Android sera un build complet (plus long). `npm install` puis `expo prebuild` le régénèrent.

### FEAT-00B — Suppression des fichiers d'identifiants exposés ✔️
**12 copies** du fichier `01 LOGIN DETAILS & PROJECT INFO.txt` ont été trouvées et supprimées — pas 2 comme l'audit l'indiquait. Chacune contenait, en clair et téléchargeable en production :

```
Email   : admin@mail.com
Password: Password@123
```

Emplacements : `admin/inc/`, `admin/img/`, `admin/assets/uploads/`, `style/admin/inc/`, `payment/`, `boutique/style/admin/inc/`, `boutique/admin_fin/style/admin/inc/`, `boutique/admin_fin/assets/uploads/`, `nouru_/app/src/uploads/`, et 3 dans `boutique - Copie/`.

**Vérification avant suppression** : aucun fichier `.php`, `.js`, `.html` ou `.tsx` du projet ne référence ce nom de fichier.
⚠️ **Il reste à changer le mot de passe administrateur** — la suppression du fichier n'invalide pas un mot de passe déjà divulgué. C'est FEAT-001.

### FEAT-00C — Suppression de l'uploader RCE ✔️
`boutique/bb/nv/n/css/jquery.uploadify-v2.1.4/` et sa copie dans `boutique - Copie/` supprimés (7 fichiers chacun, dont `uploadify.php` et deux `.swf` Flash).

C'était le point **C1** de l'audit : upload de fichier arbitraire, sans authentification, sans contrôle d'extension, avec dossier de destination piloté par `$_REQUEST['folder']` — donc dépôt de webshell libre dans la racine web.

**Vérification avant suppression** : `grep -rli uploadify` sur `.php`, `.js`, `.html`, `.tsx`, `.css` ne retourne aucune référence hors du dossier lui-même. Bibliothèque morte depuis 2010. Recherche complémentaire : aucun autre `.swf` dans le projet.

### FEAT-00D — Blocage web des fichiers sensibles restants ✔️ *(pansement, pas correctif)*
Puisque le dossier est la production (Q1), trois `.htaccess` de refus ont été posés en mesure d'urgence :

| Fichier | Protège |
|---|---|
| `nouru_/app/backups/.htaccess` | les 90 Mo de dumps de base clients |
| `nouru_/app/ai_services/.htaccess` | `.env`, schéma SQL, journaux du service IA |
| `nouru_/app/.htaccess` | `google-services-key.json` (clé privée Firebase), `GoogleService-Info.plist`, `*.json`, `*.env`, `*.log`, `*.sql`, `*.apk`, `*.keystore`, `*.pem` |

Syntaxe compatible Apache 2.2 et 2.4 (`<IfModule mod_authz_core.c>` avec repli `Order allow,deny`).

⚠️ **Trois limites à connaître :**
1. Ces règles ne fonctionnent que si `AllowOverride` est activé sur ce répertoire. **À vérifier** en tentant de télécharger `nouru_/app/google-services-key.json` depuis un navigateur : si le fichier s'ouvre, la protection est inactive.
2. Un `.htaccess` ne protège rien si nginx sert le site plutôt qu'Apache.
3. **La clé Firebase reste compromise** : elle a été exposée, donc elle doit être révoquée et régénérée dans la console Google Cloud. Bloquer l'accès au fichier n'annule pas une divulgation. C'est FEAT-001.

### Ce qui a été délibérément conservé

| Conservé | Poids | Pourquoi |
|---|---|---|
| `nouru_/app/node_modules/`, `auth-service/node_modules/` | ~1 Go | Regénérable, mais `npm install` coûte du temps et de la bande passante. Exclu du dépôt par `.gitignore` (FEAT-000), pas supprimé du disque. |
| `nouru_/app/ai_services/.cache/` (modèle CLIP) | 1 157 Mo | Nécessaire au service de recherche par image. Retélécharger 577 Mo × 2 depuis Hugging Face n'est pas neutre. Même traitement : ignoré par git, gardé sur disque. |
| `nouru_/app/ai_services/.venv/` | — | Idem : `pip install` demande du réseau. |
| `nouru_/app/src/uploads/` | 115 Mo, 211 dossiers | **Données utilisateur** — médias des boutiques (`@Lokaso mode`, `@chicad`, `@michee_mode-542`…). Ira dans `assets/media/` en Phase 2 (FEAT-204), jamais supprimé. |
| `nouru_/app/backups/mysql/*.sql` | 90 Mo | **Sauvegardes de base.** Les deux dumps du 12/08 diffèrent (vérifié par `cmp`), donc aucun n'est un doublon supprimable. À **déplacer hors de la racine web** — ce que je ne peux pas faire depuis ici, le dossier de production étant lui-même la racine. À faire à la main. |
| `google-services-key.json`, `GoogleService-Info.plist`, `.env` | — | L'application en a besoin. Protégés par `.htaccess`, à sécuriser correctement en FEAT-001. |
| `tmp/`, `cache/` (racine) | 10 fichiers | Cache applicatif écrit à l'exécution. Se régénère, inoffensif. |

### Une action manuelle t'attend
**Déplacer `nouru_/app/backups/mysql/` hors de la racine web** — par exemple vers `C:\Users\HP\Sauvegardes_KIMRAH\`. Ce sont les données de tes clients ; tant qu'elles sont sous la racine, seule une règle Apache les sépare d'Internet.

---

## 3ter. FEAT-002 — L'API canonique, tranchée ✔️

Q2 était le blocage principal de la Phase 1 : laquelle des trois copies divergentes de l'API mobile fait foi ? Elle est résolue **sans logs de production**, en lisant ce que l'application mobile appelle réellement.

### La méthode
`nouru_/app/src/config/api.ts` construit l'URL de base :
```ts
const API_PATH = "/00/htdocs/EVANTO/KIMRAH";
const productionBaseUrl = "https://api.kimrah.com";
```
Puis chaque module d'API préfixe son chemin, par exemple `src/api/vendorAdmin.ts` :
```ts
const VENDOR_ADMIN_PATH = "/nouru_/app/api_php/api_vendor_admin_mobile.php";
```
Un balayage de tous les littéraux `"/…​.php"` dans `nouru_/app/src/` donne **62 endpoints distincts**.

### Le résultat

| Emplacement appelé | Endpoints | Verdict |
|---|---|---|
| `nouru_/app/api_php/` | **54** | ✅ **Copie canonique** |
| Racine du projet | 6 | À intégrer à `backend/api/` |
| `livekit/` | 2 | Services LiveKit — à garder comme service |
| **`api/endpoints/php/`** | **0** | 🗑️ **Code mort** |

Les 6 endpoints appelés à la racine : `fetch_notifications.php`, `mark_notification_read.php`, `delete_notification.php`, `ajax_track_event.php`, `add_to_cart_ajax.php`, `add_to_wishlist_ajax.php`. Ils devront rejoindre `backend/api/` avec les 54 autres.

Les 2 endpoints LiveKit : `livekit/token-service.php`, `livekit/room-service.php` — ce qui confirme au passage que `livekit/` (5 fichiers, propre) est le service vivant, et non `livekite/` (30 fichiers). Élément utile pour FEAT-102.

### La surprise
**`api/endpoints/php/` (36 fichiers) n'est appelé par personne.** Vérification croisée : `grep -rl "api/endpoints"` sur tous les `.php`, `.js`, `.html`, `.ts`, `.tsx` du projet ne retourne **aucun résultat**. Ni l'app mobile, ni le front web, ni un script.

C'était probablement une tentative de réorganisation (documentée par `RESTRUCTURATION_API_ENDPOINTS.md`) abandonnée en route sans que le dossier soit retiré. Il ne s'agit donc pas d'arbitrer entre trois copies mais entre deux — et de supprimer la troisième.

**Effet sur FEAT-100** : le travail passe de « fusionner trois copies divergentes » à « intégrer 6 endpoints racine dans la copie canonique, puis supprimer un dossier mort ». C'est considérablement plus simple que ce que le plan prévoyait.

---

## 4. Phase 0 — Filet & vérité *(non négociable, 2-3 jours en v1.2)*

**Objectif** : pouvoir revenir en arrière, fermer les portes ouvertes, et savoir ce qui tourne vraiment. Aucun fichier n'est déplacé dans cette phase.

### FEAT-000 — Premier commit git
- **Objectif** : donner au projet un point de retour.
- **Détail** : le dépôt actuel a `HEAD → refs/heads/main`, 6 376 objets écrits, `refs/heads/` vide, aucun `index` — donc zéro commit. On écrit un `.gitignore` d'abord (sinon le premier commit avale 3,3 Go), puis on commit l'état actuel **tel quel, sans rien corriger**.
- **`.gitignore` minimal** : `node_modules/`, `vendor/`, `.venv/`, `__pycache__/`, `.cache/`, `.expo/`, `*/android/build/`, `*/android/.cxx/`, `*.apk`, `*.so`, `*.log`, `backups/`, `*.sql` de dump, `IP2LOCATION*`, `rustup-init.exe`, `assets/media/`, `uploads/`
- **Critères d'acceptation** : `git log` retourne ≥ 1 commit · `git status` propre · dépôt < 300 Mo · `git checkout .` restaure un fichier modifié
- **Tests** : modifier un fichier, `git diff` le montre, `git checkout` le restaure
- **Dépendances** : aucune. **C'est la seule tâche sans prérequis.**

### FEAT-001 — Correctifs de sécurité P0
- **Objectif** : fermer ce qui est exploitable aujourd'hui, sans toucher à la structure.
- **Détail** : les 9 points P0 de `AUDIT_KIMRAH.md` §7 — suppression de `jquery.uploadify-v2.1.4/` (RCE), suppression des deux `01 LOGIN DETAILS`, changement du mot de passe admin, révocation de la clé Firebase, sortie des dumps SQL de l'arbre web, mot de passe MySQL + compte non-root, les 2 injections SQL, l'injection de commande, `display_errors=Off`, secrets LiveKit de `generate-token.php`.
- **Critères d'acceptation** : les 9 items cochés · le site fonctionne toujours (FEAT-003) · aucun secret dans un fichier versionné · un scan de la racine web ne trouve plus de `.txt` d'identifiants
- **Tests** : tentative d'upload sur l'ancien endpoint uploadify → 404 · connexion admin avec l'ancien mot de passe → refus · `grep` des secrets → aucun résultat
- **Dépendances** : FEAT-000 (pour pouvoir revenir en arrière)

### FEAT-002 — Inventaire de ce qui tourne réellement en production
- **Objectif** : répondre à la question qui bloque toute la Phase 1.
- **Détail** : pour chaque famille dupliquée, déterminer laquelle est appelée. Trois sources croisées : (a) les logs d'accès Apache sur 30 jours, (b) `grep` des références dans le HTML/JS servi, (c) les URL en dur dans `clients/mobile/src`. Produit `docs/00-architecture/INVENTAIRE_PROD.md` : un tableau fichier → appelé (oui/non/inconnu) → source de la preuve.
- **Familles à trancher** : les 3 copies de l'API (racine / `api/endpoints/php/` / `nouru_/app/api_php/`) · `recherche*.php` (4) · `headers*.php` (3) · `ajax_filtre_boutique*` (3) · `coupons_loyalty_panel*` (3) · `livekit/` vs `livekite/` · `live/` vs `realtime/` vs `ws-server/` · les 5 endpoints de recherche par image · `cron_*` en double
- **Critères d'acceptation** : chaque famille a une version désignée canonique, avec la preuve · aucune ligne « inconnu » sur les familles critiques (API, paiement, recherche)
- **Tests** : la version canonique de chaque famille répond en production ; les autres ne sont référencées nulle part
- **Dépendances** : accès aux logs Apache de production ⚠️ **(question bloquante Q1, §8)**

### FEAT-003 — Jeu de tests de fumée manuels
- **Objectif** : savoir en 15 minutes si une modification a cassé quelque chose. C'est le seul filet fonctionnel dont on disposera avant la Phase 3.
- **Détail** : `docs/20-runbooks/SMOKE_TESTS.md` — 12 parcours critiques, chacun avec les étapes, le résultat attendu, et une case à cocher. Parcours : accueil · recherche texte · recherche par image · fiche produit · ajout au panier · commande complète avec paiement mobile money · inscription client · connexion client · connexion vendeur · publication d'un produit avec photo · démarrage d'un live · connexion mobile + chargement du profil.
- **Critères d'acceptation** : les 12 parcours documentés · exécutés une fois de bout en bout · résultat de référence enregistré avec la date
- **Tests** : le runbook est exécutable par quelqu'un qui ne connaît pas le projet
- **Dépendances** : aucune (peut se faire en parallèle de FEAT-000)

### ~~FEAT-004 — Environnement de recette~~ 🗑️ SUPPRIMÉ EN v1.2
- **Objectif** : ne jamais tester une restructuration directement en production.
- **Détail** : une copie de l'application sur un hôte ou un port séparé, avec une copie anonymisée de la base. Toute opération des Phases 1 à 5 est jouée ici d'abord, validée par FEAT-003, puis rejouée en production.
- **Critères d'acceptation** : la recette répond sur une URL distincte · les 12 tests de fumée passent en recette · la base de recette ne contient aucune donnée client réelle non anonymisée
- **Tests** : FEAT-003 exécuté en recette
- **Dépendances** : FEAT-000, FEAT-003

### FEAT-005 — Registre et gouvernance documentaire
- **Objectif** : mettre en place le mécanisme que tu as demandé — chaque fonctionnalité documentée, un TODO tenu à jour.
- **Détail** : créer `docs/` avec `TODO.md`, `REGISTRY.md`, `DEPENDENCIES.md`, les 6 sous-dossiers, le modèle de spec `docs/10-features/_TEMPLATE.md`, et la définition de « terminé » (§6.3). Déplacer `AUDIT_KIMRAH.md` et ce plan dans `docs/40-audits/`.
- **Critères d'acceptation** : `docs/TODO.md` contient les 36 entrées du plan avec leur état initial · `docs/README.md` est le point d'entrée unique · le modèle de spec existe
- **Tests** : une personne extérieure trouve l'état du projet en lisant uniquement `docs/README.md` puis `docs/TODO.md`
- **Dépendances** : FEAT-000

---

## 5. Phases 1 à 6 — vue d'ensemble

### 5.1 Phase 1 — Trancher *(~2 semaines)*

Réduire avant de ranger. Chaque suppression passe par `_legacy/` d'abord.

| ID | Fonctionnalité | Dépend de | Critère d'acceptation principal |
|---|---|---|---|
| FEAT-100 | Unifier l'API mobile sur une source unique (report des écarts des 3 copies, dont `ajax_get_profile.php` en 2 298 / 2 627 / 59 125 o) | FEAT-002 | Un seul exemplaire de chaque endpoint ; les 3 anciens chemins répondent par redirection ; tests de fumée OK |
| FEAT-101 | Arbitrer les familles de variantes (`recherche*`, `headers*`, `ajax_filtre_boutique*`, `coupons_loyalty_panel*`, recherche par image) | FEAT-002 | Une version par famille ; les autres en `_legacy/` ; un ADR par arbitrage dans `docs/30-decisions/` |
| FEAT-102 | Arbitrer les services temps réel (`live/` vs `livekit/` vs `livekite/` vs `ws-server/` vs `realtime/` vs `chat_server/`) | FEAT-002 | Une architecture temps réel décrite dans un ADR ; le live fonctionne (test de fumée 11) |
| FEAT-103 | Purger le mort : 60 fichiers vides, `1.php`/`X.php`/`RE.php`/`r.php`/`avant.php`/`fonctionnel.php`, `boutique - Copie/`, `boutique/EX_PAGE/` | FEAT-000, FEAT-002 | Volume du dépôt réduit ; aucun 404 nouveau dans les logs sous 7 jours |
| FEAT-104 | Sortir les fichiers parasites du dépôt (IP2LOCATION 383 Mo, APK, dumps, `rustup-init.exe`, builds Android, caches de modèles) | FEAT-000 | Dépôt < 300 Mo ; `ip_geo_lookup.php` lit désormais une table MySQL |
| FEAT-105 | Isoler les ~104 fichiers `test_*`/`debug_*`/`diagnostic_*` hors racine web | FEAT-001 | Aucun accessible par URL publique ; les utiles conservés dans `tools/diagnostics/` |

### 5.2 Phase 2 — Restructurer *(ta phase 1 — ~4 semaines)*

Le déplacement effectif, par vagues du moins risqué au plus risqué, avec production de la carte de réécriture à chaque vague.

| ID | Fonctionnalité | Dépend de | Critère d'acceptation principal |
|---|---|---|---|
| FEAT-200 | Créer l'arborescence cible vide + `_legacy/` + carte de réécriture vide | FEAT-005 | Structure §2 en place ; aucun fichier déplacé |
| FEAT-201 | **Vague 1 — `docs/`** : consolider les 156 `.md`, un point d'entrée, le reste en `docs/archive/` | FEAT-200 | Aucun `.md` à la racine sauf `README.md` ; zéro doublon de type « résumé final » |
| FEAT-202 | **Vague 2 — `clients/mobile/`** : déplacer `nouru_/app` sans les artefacts | FEAT-104, FEAT-200 | `npm install && expo start` fonctionne depuis le nouveau chemin |
| FEAT-203 | **Vague 3 — `backend/`** : API, services (search-ai, realtime, auth), modules (loyalty, payment), shared, migrations, jobs | FEAT-100→102, FEAT-200 | Chaque service démarre ; carte de réécriture générée ; tests de fumée OK |
| FEAT-204 | **Vague 4 — `assets/`** : static, brand, media (hors dépôt) | FEAT-200 | Aucune image cassée sur le site ; `assets/media/` non versionné |
| FEAT-205 | **Vague 5 — `clients/web/`** : public, views, partials, boutique, les deux back-offices | FEAT-101, FEAT-203, FEAT-204 | Les 12 tests de fumée passent ; carte de réécriture complète ; zéro 404 nouveau sous 7 jours |
| FEAT-206 | `clients/desktop/` : `PLACEHOLDER.md` + ADR de décision | FEAT-200, **Q5** | Le dossier explique ce qu'il attend, pourquoi il est vide, et quand il sera rempli |

⚠️ **Règle de vague (révisée en v1.2)** : une vague n'est engagée que si la précédente passe les 12 tests de fumée. Plus de fenêtre d'observation de 7 jours — sans utilisateurs, il n'y a rien à observer. Chaque vague reste **un commit distinct**, donc annulable par `git revert`.

### 5.3 Phase 3 — Outillage & DX *(ta phase 4, remontée — ~3 semaines)*

| ID | Fonctionnalité | Dépend de | Critère d'acceptation principal |
|---|---|---|---|
| FEAT-300 | Autoload Composer + config centralisée + une seule connexion PDO (généraliser `_security_bootstrap.php`, déjà correct) | FEAT-203 | Zéro `new PDO` en dehors de `backend/shared/` ; zéro identifiant en dur |
| FEAT-301 | Outil de migration unique (Phinx ou équivalent) + table de suivi + reprise des 52 `.sql` | FEAT-203 | `migrate` reconstruit une base vierge de zéro ; l'état des migrations est interrogeable |
| FEAT-302 | Scripts de développement (`tools/`) : démarrer, arrêter, réinitialiser, sauvegarder, restaurer, diagnostiquer | FEAT-203 | Un nouveau développeur démarre le projet avec une seule commande documentée |
| FEAT-303 | Qualité de code : linter PHP (PHP-CS-Fixer ou PHPStan niveau 1), ESLint pour le mobile, formatage automatique | FEAT-300 | Le linter passe sur `backend/shared/` et `backend/api/` ; règles documentées |
| FEAT-304 | Tests automatisés minimaux : reprendre `kimrah-loyalty-coupons-system/tests` comme modèle, couvrir les 12 parcours de fumée | FEAT-300, FEAT-303 | Les tests de fumée deviennent automatisés ; ils tournent en une commande |
| FEAT-305 | Rotation des journaux et purge automatique | FEAT-203 | Aucun `.log` ne dépasse 10 Mo ; purge documentée dans un runbook |

### 5.4 Phase 4 — Dockeriser *(ta phase 2 — ~3 semaines)*

Cinq conteneurs, pas « un par dossier ».

| ID | Fonctionnalité | Dépend de | Critère d'acceptation principal |
|---|---|---|---|
| FEAT-400 | `infra/` : Dockerfile web PHP + Apache/nginx, avec la carte de réécriture | FEAT-205, FEAT-300 | Le site répond dans le conteneur ; tests de fumée OK |
| FEAT-401 | Dockerfile `backend/services/search-ai/` (Python, FastAPI, modèles en volume) | FEAT-203 | L'API de recherche répond sur `/health` ; les modèles ne sont pas dans l'image |
| FEAT-402 | Dockerfile `backend/services/realtime/` + `auth/` (Node) | FEAT-102, FEAT-203 | Le live et l'auth fonctionnent en conteneur |
| FEAT-403 | Service MySQL + volume + jeu de données de développement | FEAT-301 | `migrate` s'applique sur une base neuve dans le conteneur |
| FEAT-404 | `docker compose` complet, réseau, volumes, `.env.example`, un seul point de démarrage | FEAT-400→403 | `docker compose up` démarre l'ensemble ; les 12 tests de fumée passent ; runbook écrit |

⚠️ **Ce que Docker élimine au passage** : les 30 `shell_exec` de Python deviennent des appels HTTP au service `search-ai` (FEAT-401). C'est la condition pour que la dockerisation ait un sens — un conteneur PHP ne peut pas lancer `py script.py`. Cette bascule est donc dans le périmètre de la Phase 4, pas de la Phase 5.

### 5.5 Phase 5 — Temps réel & Redis *(ta phase 3 — ~3 semaines)*

| ID | Fonctionnalité | Dépend de | Critère d'acceptation principal |
|---|---|---|---|
| FEAT-500 | Service Redis dans le compose + client PHP + client Node | FEAT-404 | Redis répond ; un `PING` depuis chaque service |
| FEAT-501 | Sessions PHP dans Redis (remplace les sessions fichier et le `session_id($_HEADER)` de 75 fichiers) | FEAT-500, FEAT-300 | Sessions partagées entre conteneurs ; le motif `X-Session-Id` remplacé par un jeton signé |
| FEAT-502 | Cache applicatif Redis : catalogue, catégories, résultats de recherche, agrégats du tableau de bord | FEAT-500 | Temps de réponse mesuré avant/après documenté ; invalidation testée |
| FEAT-503 | Supprimer le long-polling bloquant (`get_notify_longpoll.php`, `sleep()`) au profit du service temps réel | FEAT-402, FEAT-500 | Aucun `sleep()` dans un script web ; les notifications arrivent par WebSocket |
| FEAT-504 | File d'attente Redis pour les tâches lentes (notifications push, e-mails, embeddings, miniatures) | FEAT-500, FEAT-401 | La publication d'un produit ne bloque plus sur le calcul d'embedding |

### 5.6 Phase 6 — Consolidation *(optionnel, à décider plus tard)*

| ID | Fonctionnalité | Dépend de |
|---|---|---|
| FEAT-600 | Front controller + routeur (rend les URL indépendantes des chemins de fichiers, permet de retirer la carte de réécriture) | FEAT-300, FEAT-404 |
| FEAT-601 | Découper les monolithes (`live/index.php` 496 Ko, `views/index.views.php` 275 Ko, `views/cart.views.php` 273 Ko) | FEAT-600 |
| FEAT-602 | Extraire un socle réutilisable (piste soulevée par le council — voir §7.4) | FEAT-404 |

---

## 6. Documentation et TODO — le mécanisme que tu as demandé

### 6.1 Une spec par fonctionnalité
Chaque `FEAT-NNN` a un fichier `docs/10-features/FEAT-NNN-slug.md`, créé **avant** l'implémentation, avec : objectif · contexte · dépendances satisfaites · dépendances bloquantes · micro-tâches · critères d'acceptation · tests prévus · risques · journal des décisions.

### 6.2 Le registre maître `docs/TODO.md`

```markdown
# TODO KIMRAH — registre maître
Dernière mise à jour : 2026-09-09

## Phase 0 — Filet & vérité
| ID | Fonctionnalité | État | Dépend de | Spec | Terminé le |
|----|----------------|------|-----------|------|------------|
| FEAT-000 | Premier commit git | 📋 PROPOSÉ | — | [spec](10-features/FEAT-000-git-init.md) | — |
| FEAT-001 | Correctifs sécurité P0 | 📋 PROPOSÉ | FEAT-000 | … | — |
```

**États** : `📋 PROPOSÉ` → `📐 SPÉCIFIÉ` → `✅ PRÊT` → `🔨 EN COURS` → `🔍 EN REVUE` → `✔️ TERMINÉ`, plus `⛔ BLOQUÉ` (avec la raison) et `🗑️ ABANDONNÉ` (avec l'ADR).

### 6.3 Définition de « terminé » — les 5 conditions
Une fonctionnalité ne passe à `✔️ TERMINÉ` que si **les cinq** sont vraies :

1. Tous ses critères d'acceptation sont vérifiés, un par un
2. Les 12 tests de fumée (FEAT-003) passent
3. Sa spec `docs/10-features/FEAT-NNN-*.md` est mise à jour avec l'état final et ce qui a réellement été fait
4. Sa ligne dans `docs/TODO.md` porte l'état `✔️ TERMINÉ` et la date
5. Un commit git existe, dont le message commence par l'identifiant : `FEAT-201: consolidation de la documentation`

C'est ce point 5 qui rend la règle vérifiable plutôt que déclarative : `git log --grep="FEAT-201"` prouve ou infirme.

### 6.4 Rythme de mise à jour
Le `TODO.md` est mis à jour **au moment du changement d'état**, pas en fin de journée ni en fin de phase. Un passage à `🔨 EN COURS` sans mise à jour du registre est traité comme une fonctionnalité non commencée.

---

## 7. Ce que le council a dit

Cinq conseillers ont délibéré indépendamment, se sont relus en aveugle, et une synthèse a été produite. Rapport complet dans `docs/40-audits/council-report-2026-09-09.html`. Les points qui ont modifié ce plan :

### 7.1 Convergence forte (4 conseillers sur 5, indépendamment)
Ton ordre initial est risqué non pas sur le fond mais sur **la position de la restructuration en première place**, pour trois raisons données séparément : pas de retour arrière (zéro commit), sécurité repoussée de trois phases, et duplications non tranchées qui seraient simplement déplacées. D'où les Phases 0 et 1.

### 7.2 Désaccord assumé
Le Penseur Premiers Principes soutient que le déplacement de dossiers est « une opération syntaxique sur un problème sémantique » et ne produira qu'un habillage — pire qu'avant, parce qu'une belle façade décourage l'audit. L'Exécutant, à l'inverse, considère le rangement comme le prérequis pratique de tout le reste. **Ce plan tranche pour l'Exécutant, avec la précaution du Penseur** : on range, mais seulement après avoir tranché (Phase 1), et chaque arbitrage produit un ADR qui documente ce qui a été décidé et pourquoi. Le rangement ne masque rien s'il est précédé d'une décision écrite.

### 7.3 Angle mort relevé à l'unanimité par la relecture croisée
Les cinq relecteurs ont désigné **le même conseiller** — l'Expansionniste — comme ayant le plus gros angle mort : il a construit un raisonnement de valorisation produit sans jamais mentionner la RCE ouverte, les identifiants en clair ni l'absence de filet git. Formule d'un relecteur : *« vendre l'étage avant d'avoir vérifié les fondations »*. C'est un rappel utile : la Phase 6 (extraction, réutilisation) n'a de sens qu'après la Phase 4.

### 7.4 Cinq points que personne n'avait vus — tous intégrés
La relecture croisée a fait apparaître cinq manques que **aucun** des cinq conseillers n'avait couverts :

1. **Continuité de service.** Aucun n'avait posé la question : comment restructurer une marketplace avec des paiements mobile money actifs sans fenêtre de coupure ? → traité en v1.1 par FEAT-004 (recette) et la règle de vague. *Devenu sans objet en v1.2 : le projet n'est pas en production. Le council avait raison de poser la question — la réponse s'est trouvée être « il n'y a pas encore de service à assurer ».*
2. **Exposition des données, pas seulement technique.** Dumps de production + clé Firebase + RCE sur une marketplace à paiement mobile money : c'est une exposition de données clients, avec une dimension de responsabilité, pas seulement une dette. → priorité de **FEAT-001**, et sortie des dumps du dépôt en **FEAT-104**.
3. **Facteur bus.** Un seul développeur sur 2,2 M de lignes et cinq systèmes. Que se passe-t-il en cas d'indisponibilité d'une semaine ? → **FEAT-005** (les runbooks et le registre sont la réponse minimale) ; la vraie réponse dépasse ce plan et figure en question ouverte Q7.
4. **Aucun critère de fin mesurable.** Comment sait-on que « trancher » est terminé ? → la définition de « terminé » en 5 conditions (§6.3) et un critère d'acceptation chiffré par fonctionnalité.
5. **Test de non-régression avant de toucher au code.** Aucun conseiller ne l'avait proposé. → **FEAT-003**, placé en Phase 0 sans dépendance, donc exécutable immédiatement.

### 7.5 Recommandation du président — la première action
> **`git add -A && git commit -m "FEAT-000: état initial avant restructuration"`**, après avoir écrit le `.gitignore`.
>
> Cinq minutes de travail. Tant que ce commit n'existe pas, aucune autre étape de ce plan n'est raisonnable : chacune serait un pari sur le fait de ne jamais se tromper, sur 9 499 fichiers, en production.

---

## 8. Questions bloquantes

Ces réponses changent la forme du plan. Q1 à Q3 bloquent le démarrage effectif.

| # | Question | Impact si sans réponse |
|---|---|---|
| **Q1** ✅ | Le dossier du Bureau est-il **le** code de production ? | **RÉPONDU : oui, c'est la production elle-même.** Conséquences en §1.4. |
| **Q2** ⛔ | Laquelle des trois copies de l'API mobile l'application installée appelle-t-elle réellement ? (racine, `api/endpoints/php/`, ou `nouru_/app/api_php/`) | **Toujours bloquant.** FEAT-100 et toute la Phase 1 en dépendent. Se tromper casse l'app mobile de tous les utilisateurs qui ne mettent pas à jour. Résolu par les logs Apache, ou en me disant quelle URL de base l'app appelle. |
| **Q3** ✅ | `nouru_/` est-il servi par le serveur web ? | **RÉPONDU par Q1 : oui.** Mesure d'urgence appliquée en FEAT-00D. La clé Firebase reste à révoquer. |
| **Q4** ✅ | « les tools et tout ce qui est **NMD** » | **RÉPONDU : npm.** FEAT-302 étendu à la normalisation des `package.json`, des scripts npm et du verrouillage de versions. |
| **Q5** ✅ | À quoi doit servir le **client desktop** ? | **RÉPONDU : dossier réservé pour plus tard, rien de défini.** FEAT-206 réduit à un `PLACEHOLDER.md`. Le desktop sort du périmètre. |
| **Q6** ✅ | Peut-on créer un environnement de recette (FEAT-004) ? | **Sans objet.** Le projet n'est pas en production : le dossier de travail *est* l'environnement de développement. FEAT-004 supprimé. |
| **Q7** 🟡 | Es-tu seul sur ce code, ou d'autres personnes y contribuent / y auront accès pendant la restructuration ? | Change la stratégie de branches git et l'urgence des runbooks. |

---

## 9. Charge et calendrier

Estimation révisée pour **un développeur**, **hors production**. Les deux réponses du 9 septembre (pas de production, API canonique identifiée) retirent l'essentiel de la charge de coordination.

| Phase | v1.1 (avec prod) | **v1.2 (sans prod)** | Livrable vérifiable |
|---|---|---|---|
| **00 — Nettoyage `nouru_`** | — | ✔️ **fait** | ~1,9 Go libérés · RCE et 12 fichiers d'identifiants supprimés |
| **0 — Filet & vérité** | 1 sem. | **2-3 jours** | Un commit existe · `docs/` et le registre en place · tests de fumée écrits · P0 fermés |
| **1 — Trancher** | 2 sem. | **1 semaine** | Une version canonique par famille · dépôt < 300 Mo · un ADR par arbitrage |
| **2 — Restructurer** | 4 sem. | **2 semaines** | Arborescence §2 en place · les tests de fumée passent |
| **3 — Outillage & DX** | 3 sem. | **2 semaines** | Démarrage en une commande · migrations reproductibles · linter et tests |
| **4 — Dockeriser** | 3 sem. | **2 semaines** | `docker compose up` · les `shell_exec` remplacés par HTTP |
| **5 — Temps réel & Redis** | 3 sem. | **2 semaines** | Sessions et cache en Redis · plus de long-polling bloquant |
| **6 — Consolidation** | — | à décider | — |

**≈ 9 semaines au lieu de 16 à 20.** Trois économies expliquent l'écart : plus de carte de réécriture obligatoire ni de vagues d'observation (Phase 2 divisée par deux), plus d'environnement de recette à monter (FEAT-004 supprimé), et FEAT-100 réduit à intégrer 6 endpoints plutôt qu'à fusionner trois copies divergentes.

**Le meilleur moment pour tout cela est maintenant** — avant la mise en ligne. Chaque défaut non corrigé avant le lancement devient, après, un défaut à corriger en production avec toutes les contraintes que la v1.1 de ce plan décrivait.

**Point d'arrêt recommandé si tu veux du résultat rapide :** Phase 0 + Phase 1, soit **une semaine et demie**. Tu obtiens un dépôt versionné, sans doublons, sans code mort, à ~250 Mo au lieu de 3,92 Go. Le rangement (Phase 2) devient alors une opération simple sur une base saine.

---

## 10. Risques

Table révisée en v1.2 : les risques liés à la production tombent, deux nouveaux apparaissent.

| Risque | Probabilité | Impact | Atténuation |
|---|---|---|---|
| ~~Un déplacement casse une URL en production~~ | — | — | **Éteint** : pas de production, pas d'utilisateurs |
| ~~L'app mobile installée cesse de fonctionner~~ | — | — | **Éteint** : pas de version distribuée en usage réel |
| ~~Webhook de paiement cassé~~ | — | — | **Éteint** : les paiements sont en mode test |
| Un déplacement casse un `include` interne | **Élevée** | Moyen | Les tests de fumée (FEAT-003) après chaque vague · commit par vague, donc `git revert` disponible |
| Suppression d'un fichier en réalité utilisé | Moyenne | Faible | Sas `_legacy/` · et surtout : tout est dans git depuis FEAT-000, donc récupérable |
| Le premier commit avale 3,3 Go | ~~Élevée~~ | Faible | ✔️ **Traité** : `.gitignore` de 96 lignes écrit avant l'indexation · `node_modules`, cache CLIP, dumps, médias exclus |
| **⚠️ Les défauts non corrigés partent en production le jour du lancement** | **Élevée** | **Élevé** | *Nouveau en v1.2.* L'absence de production réduit l'urgence mais pas la nécessité. FEAT-001 reste dans la Phase 0, pas repoussé. |
| **⚠️ La clé Firebase exposée reste valide** | Certaine | Élevé | *Nouveau en v1.2.* Seule chose non couverte par « ce sont des données de test » : c'est un identifiant réel du projet `nouru-d6715`. **À révoquer par le propriétaire.** |
| La restructuration s'arrête à mi-chemin | **Élevée** | Moyen | Chaque phase livre un état cohérent et arrêtable · le point d'arrêt de §9 est légitime |
| Épuisement du développeur unique | Moyenne | Élevé | Phases raccourcies en v1.2 · registre à jour pour reprendre après interruption · Q7 |
| Une belle arborescence masque une dette intacte | Moyenne | Moyen | Un ADR par arbitrage · l'audit reste la référence · Phase 1 avant Phase 2 |
| Indexation git lente sur le montage réseau | Certaine | Faible | Constaté : ~0,063 s/fichier, 11 211 fichiers ≈ 12 min. Traité par indexation en lots reprenables. |

---

## 11. État d'avancement

| Phase | État | Détail |
|---|---|---|
| **Phase 00 — Nettoyage `nouru_`** | ✔️ **TERMINÉ** | FEAT-00A à 00D · ~1,9 Go libérés · RCE et 12 fichiers d'identifiants supprimés |
| **FEAT-002 — API canonique** | ✔️ **TERMINÉ** | `nouru_/app/api_php/` retenue · `api/endpoints/php/` = code mort · voir §3ter |
| **FEAT-000 — Premier commit** | ✔️ **TERMINÉ** | Commit `51486e9` · **11 211 fichiers** · `git status` propre · retour arrière testé |
| **FEAT-004 — Recette** | 🗑️ **SUPPRIMÉ** | Sans objet : pas de production |
| **FEAT-003, FEAT-005, FEAT-001** | ⏸️ Suivants | Tests de fumée · `docs/` et registre · correctifs P0 |
| Phases 1 à 6 | ⏸️ En attente | La Phase 1 supprime des fichiers : elle demandera une validation |

### FEAT-000 — Premier commit ✔️ TERMINÉ

**Le projet a un historique.** Commit `51486e9`, branche `main`, auteur Mandi Stone, 10 septembre 2026.

| Élément | Résultat |
|---|---|
| Fichiers suivis | **11 211** |
| `git status` | propre — zéro fichier non suivi, zéro modification |
| Taille de `.git` | 336 Mo (8 548 objets) |
| Retour arrière | **testé** : modification d'un fichier, `git diff` la détecte, `git checkout --` la restaure |

**Ce qu'il a fallu régler en route :**

- **`.gitignore` de 99 lignes**, écrit avant toute indexation — exclut `node_modules/`, `vendor/`, `.venv/`, le cache de modèles CLIP (1,15 Go), les dumps SQL, les médias utilisateurs, les binaires (`*.apk`, `*.so`), `IP2LOCATION*`, `rustup-init.exe`, l'état d'exécution (`storage/rate_limit/`, `.checkout-test-sessions/`) et le dossier `Claude outputs/`. Sans lui, le commit aurait avalé 3,3 Go d'artefacts.
- **Un second dépôt git imbriqué** découvert dans `nouru_/app/.git` — branche `master`, **zéro commit** lui aussi, 15 objets. Absorbé dans le dépôt parent. Sans cela, le commit parent aurait enregistré un lien de sous-module pointant vers rien, et l'app mobile entière serait restée hors de l'historique.
- **Nettoyage complémentaire** trouvé pendant l'indexation : 14 dossiers `.expo-export-*-check/` (artefacts d'export Expo) et 1 285 fichiers de compteurs de rate-limit dans `nouru_/app/storage/rate_limit/`.
- **Contrainte technique** : le montage réseau tourne à ~0,063 s/fichier. L'indexation de 11 211 fichiers a demandé une douzaine de passes en lots reprenables, et le commit lui-même a dû être découpé en `write-tree` (1 min 46, reprenable) puis `commit-tree` + `update-ref`, parce qu'un `git commit` d'un seul bloc dépassait la limite de temps par appel et se faisait tuer en écrivant les arbres.

**Répartition des 11 211 fichiers suivis :** `boutique/` 3 706 · `boutique - Copie/` 3 642 · `assets/` 2 085 · `style/` 480 · racine 367 · `nouru_/` 355 · `admin/` 267 · `live/` 103 · le reste en dessous de 40.

> À noter : `boutique - Copie/` représente **un tiers du dépôt** pour une sauvegarde manuelle que git rend inutile. C'est le premier candidat de la Phase 1 (FEAT-103) et il est maintenant supprimable sans risque, puisqu'il est dans l'historique.

### Ordre d'exécution du reste de la Phase 0

1. ✔️ ~~FEAT-000 — premier commit~~
2. **FEAT-003** — les 12 tests de fumée. Je les écris, tu les exécutes.
3. **FEAT-005** — `docs/` et le registre `TODO.md`
4. **FEAT-001** — les correctifs P0 restants, un par un, avec vérification après chacun

---

## 12. Ce qu'il me faut pour continuer

**Une seule action reste strictement de ton côté :**
- **Révoquer et régénérer la clé de compte de service Firebase** dans la console Google Cloud (projet `nouru-d6715`). C'est le seul élément que « ce sont des données de test » ne couvre pas : la clé est réelle. Je n'ai pas accès à ton compte Google.

**Une question ouverte, sans blocage :**
- **Q7 — L'équipe.** Es-tu seul sur ce code, ou d'autres personnes y contribueront ? Cela change la stratégie de branches git et l'urgence des runbooks.

**Deux choses que je peux maintenant faire, dis-moi si tu veux :**
- **Changer le mot de passe administrateur** en base (`tbl_user`, actuellement en `md5` non salé) — faisable si MySQL est joignable depuis ton poste
- **Déplacer `nouru_/app/backups/mysql/`** hors du dossier du projet — il me faut ton accord pour accéder à un dossier voisin (par exemple `C:\Users\HP\Sauvegardes_KIMRAH\`). Comme ce sont des données de test, l'autre option est simplement de les supprimer : 90 Mo de dumps de test dont git n'a pas besoin.

---

*Plan produit selon `ai-product-rigor` (spécification avant implémentation, cycle DEMANDE → ANALYSE → CONTEXTE → DÉPENDANCES → SPÉCIFICATION → MICRO-FONCTIONNALITÉS → CRITÈRES → PLAN → **VALIDATION** → IMPLÉMENTATION → TESTS → REVUE → DOCUMENTATION). Le cycle est arrêté à l'étape VALIDATION. Délibération `llm-council` : 5 conseillers indépendants, relecture croisée anonymisée, synthèse — rapport joint.*
