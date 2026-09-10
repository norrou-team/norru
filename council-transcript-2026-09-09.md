# Transcript complet — LLM Council · Restructuration KIMRAH

**Date** 9 septembre 2026
**Objet** Ordre et contenu du plan de restructuration du projet KIMRAH
**Composition** 5 conseillers indépendants → 5 relectures croisées anonymisées → 1 synthèse
**Méthodologie** LLM Council (Andrej Karpathy), adaptation Claude Code

---

## 1. Question originale de l'utilisateur

> « Alors, l'application est un peu en désordre, elle est trop dure, elle a une architecture bizarre. J'aimerais que tu fasses un plan pour rendre d'abord les dossiers simples à lire, simples à comprendre, et tu la découpes de la plus bonne manière. Voici les principaux découpages : un dossier `Docs`, là où on va commencer à mettre toute la documentation. Ensuite un dossier `Clients`, et dans Clients on aura Web, Mobile et Desktop — c'est là où on aura nos trois clients. Après on aura notre autre dossier qu'on va appeler `Backend`, soit API soit serveur, c'est là où on va mettre notre API. Et on aura un autre dossier qui va s'appeler `Assets` : c'est là où on va mettre tout ce qui est images, tout ce qui est photos, tout ce qui sera un truc partagé.
>
> Fais-moi un plan aussi que je dois d'abord valider avant que tu ne continues. Ensuite : dockeriser tous les dossiers, puis toute l'application. Ensuite ajouter des concepts temps réel, c'est-à-dire des caches Redis et beaucoup d'autres choses. Quatre, ajouter tout ce qui facilitera les développements, les tools et tout ce qui est NMD. Chaque fonctionnalité à mettre doit être documentée, documentée à la fin, et on aura une forme de ToDo. Chaque ToDo sera mis à jour selon une tâche accomplie. »

---

## 2. Question cadrée transmise aux conseillers

### Contexte factuel fourni (issu de `AUDIT_KIMRAH.md`)

**Nature du projet** : marketplace e-commerce congolaise (Kinshasa, RDC), développée par une petite équipe (un développeur principal), **en production**.

**Volumétrie** : 9 499 fichiers · 3,92 Go · 2,2 M de lignes · PHP 945 fichiers / 247 k lignes · Python 87 fichiers · React Native TS/TSX 105 fichiers / 53 k lignes · SQL 52 fichiers · 156 fichiers Markdown dont 56 à la racine · 113 tables `tbl_*`.

**Cinq applications empilées dans un même dossier, sans frontière** :
1. Socle e-commerce PHP acheté sur codeastro.com (« ecommerceweb », recommandé PHP 5.6/7.4, hors support) → `admin/` (78 PHP), `style/admin/`, `views/`, `function/function.php`
2. Marketplace multi-boutiques interne → `boutique/` (210 PHP), `boutique/admin_fin/` (145 PHP), ~142 scripts PHP à la racine
3. Moteur de recherche IA Python : FastAPI + sentence-transformers + CLIP, recherche sémantique texte et image
4. Live commerce temps réel : `live/`, `livekit/`, `livekite/`, `ws-server/`, `realtime/`, `chat_server/` (vide)
5. NOURU : app mobile React Native/Expo + API PHP dédiée (68 endpoints) + micro-service auth Node + paiement MaxiCash/Flutterwave — la partie la mieux construite

**Problèmes structurels** : zéro commit git (dépôt initialisé, `refs/heads/` vide, 6 376 objets orphelins) · sauvegarde manuelle `boutique - Copie/` (2 119 fichiers, 130 Mo) · triple duplication divergente de l'API mobile (`ajax_get_profile.php` : 2 298 / 2 627 / 59 125 octets) · versionnage par duplication de fichier (`recherche*.php` ×4, `headers*.php` ×3) · 60 fichiers vides · ~104 fichiers `test_*`/`debug_*`/`diagnostic_*` publics · aucun framework, routeur ou autoloader · monolithes (`live/index.php` 496 Ko) · `shell_exec` PHP→Python à 30 endroits · migrations SQL sur 4 emplacements.

**Sécurité** : upload arbitraire non authentifié (uploadify 2010) → RCE · identifiants admin par défaut en clair dans la racine web · clé privée Firebase en clair · dumps SQL de 41 Mo dans l'arbre web · MySQL root sans mot de passe en dur dans 47 fichiers · 2 injections SQL · 1 injection de commande · CORS `*` sur 51 fichiers · `session_id()` piloté par en-tête client sur 75 fichiers.

**Performance** : 188 fichiers avec requête SQL dans une boucle · 229/694 fichiers avec `SELECT *` · long-polling bloquant avec `sleep()`.

**Ce qui va bien** : 93 % de requêtes préparées (3 016 vs 220) · `_security_bootstrap.php` correct (`.env`, allowlist CORS, prod/dev) · `upload_media.php` avec whitelist MIME · module `kimrah-loyalty-coupons-system/` proprement structuré (src, tests, migrations, docs).

### Arborescence cible demandée

```
docs/          → toute la documentation
clients/
  web/         → client web
  mobile/      → client mobile
  desktop/     → client desktop (n'existe pas encore)
backend/       → l'API / le serveur
assets/        → images, photos, tout ce qui est partagé
```

### Séquence demandée
1. Restructurer les dossiers · 2. Dockeriser chaque dossier puis l'app · 3. Temps réel + Redis · 4. Outillage de développement
Exigence transversale : chaque fonctionnalité documentée à la fin, avec un TODO tenu à jour.

### Question posée
**Ce plan et cet ordre sont-ils les bons ? Qu'est-ce qui va mal tourner ? Qu'est-ce qui manque ? Sur quoi faut-il commencer réellement ?**

### Enjeu
Une marketplace en production, en RDC, avec une petite équipe. Un mauvais choix de séquence peut casser le site en production, faire perdre des semaines, ou produire une belle arborescence sur une base toujours vulnérable. À l'inverse, ne rien faire laisse un dépôt inexploitable à plusieurs et une RCE ouverte.

---

## 3. Réponses des conseillers (tour 1, en parallèle, sans consultation)

### 3.1 Le Contrarien

Ce plan est dangereux dans son ordre exact tel qu'énoncé, et voici pourquoi.

**Le vice caché : « restructurer » n'est pas une opération neutre ici.** Sur un projet normal, déplacer des fichiers dans `backend/`, `clients/web/`, `assets/` est mécanique. Ici, 30 emplacements font du `shell_exec` PHP→Python avec des chemins probablement relatifs ou absolus codés en dur, 142 scripts à la racine s'incluent entre eux par chemin, et il existe une **triple duplication divergente** de l'API mobile (`ajax_get_profile.php` en 3 tailles différentes : 2 298 / 2 627 / 59 125 octets). Avant de déplacer un seul fichier, il faut savoir *laquelle des trois versions* est celle qui tourne réellement en production. Personne dans le contexte fourni ne le dit. Renommer/déplacer sans avoir répondu à cette question, c'est déplacer un mensonge dans une jolie arborescence.

**Le vrai piège : zéro commit git.** On restructure un projet en production, en RDC, sans filet de retour arrière. Si le déplacement casse un `include` relatif quelque part dans les 496 Ko de `live/index.php` ou les 273 Ko de `cart.views.php`, il n'y a ni `git diff` ni `git revert` — juste la sauvegarde manuelle `boutique - Copie/`, qui elle-même ne couvre qu'un sous-ensemble. **Étape zéro, non négociable, absente du plan : `git init` réel, premier commit de l'état actuel tel quel, avant de toucher à quoi que ce soit.** Ça ne prend pas une heure, et sans ça toute la suite est un pari.

**L'ordre proposé enterre la sécurité derrière trois étapes.** Upload RCE non authentifié, mot de passe MySQL root en dur dans 47 fichiers, clé Firebase en clair, dumps SQL de 41 Mo dans l'arbre web accessible : ce ne sont pas des dettes techniques, ce sont des portes ouvertes *aujourd'hui*, en production. Les corriger n'attend pas la dockerisation ni le Redis. Un attaquant ne se soucie pas de votre roadmap.

**Le point aveugle du propriétaire : « simple à lire » suppose qu'on sait déjà lequel des fichiers dupliqués est le bon.** `recherche.php`/`recherche_fixed.php`/`recherche_pro.php`/`recherche_intelligent.php` — ranger ça dans une belle arborescence sans trancher lequel est actif, c'est juste déplacer le chaos, pas le résoudre.

Ordre réel à imposer : (0) git init + commit, (1) fermer les failles actives sans toucher à la structure, (2) identifier le code réellement exécuté en prod, (3) *alors* restructurer.

### 3.2 Le Penseur Premiers Principes

La question posée n'est pas la bonne. Le propriétaire demande « comment déplacer les fichiers dans les bons dossiers », mais ce qu'il faut résoudre, c'est « pourquoi ce dépôt est-il illisible et dangereux ». Ce ne sont pas le même problème, et l'arborescence cible ne touche à aucun des deux.

Dépouillons. Est-ce que l'arborescence `docs/clients/backend/assets` va rendre le projet « simple à lire, simple à comprendre » ? Non. La difficulté de lecture ne vient pas de l'emplacement des fichiers dans le disque, elle vient de ce que **cinq systèmes différents, avec cinq modèles mentaux différents (un socle acheté hors-support, une marketplace maison, un moteur IA Python, un temps réel épars, une app mobile bien faite), partagent le même espace de noms, la même base de données, et le même exécutable PHP sans frontière de processus.** Renommer `boutique/` en `backend/marketplace/` ne change rien à ça : `ajax_get_profile.php` existera toujours en trois versions divergentes, juste dans un dossier qui porte un plus joli nom. Un déplacement de dossier est une opération syntaxique sur un problème sémantique. Il produira, au mieux, un habillage — un repo qui a l'air propre en surface et qui est toujours structurellement le même chaos en dessous, ce qui est *pire* qu'avant, parce que la belle façade décourage désormais l'audit qu'il faudrait continuer à faire.

Deuxième présupposé à casser : « restructurer » suppose qu'il existe une seule application à restructurer. Il y en a cinq, avec des cycles de vie, des niveaux de qualité et des degrés de criticité différents. Les traiter comme un seul dossier à réorganiser, c'est déjà avoir accepté leur fusion de fait — la même erreur qui a produit ce dépôt.

Troisième présupposé : que l'ordre proposé (ranger → dockeriser → temps réel → outillage) est neutre en risque. Il ne l'est pas : dockeriser un dossier avant d'avoir éliminé le `shell_exec` PHP→Python, les identifiants root en dur, ou décidé lequel des trois `ajax_get_profile.php` fait foi, revient à sceller la duplication et la RCE dans une image versionnée, avec une doc à jour qui la légitime.

Ce sur quoi il faut réellement commencer : pas déplacer, mais **trancher**. Pour chaque triplet dupliqué, désigner une version canonique et supprimer les autres. Pour chacune des cinq applications, décider si elle reste, meurt, ou devient un service isolé avec sa propre frontière réseau. Ça, c'est un travail de décision humaine, fichier par fichier — pas un `mv` en masse, et pas quelque chose qu'un plan en quatre phases avec Docker en case 2 va accomplir tout seul.

### 3.3 L'Expansionniste

Ce que tout le monde va voir dans cet audit, c'est de la dette. Ce que je vois, c'est un inventaire d'actifs que Mandi n'a pas encore réalisé qu'il possède — et la restructuration proposée, si elle est bien menée, est le moment de les faire sortir.

**Le vrai sous-évalué : NOURU n'est pas un module, c'est le produit.** Une petite équipe congolaise a livré recherche sémantique texte+image par CLIP, live commerce avec intervention spectateur en visio, et paiement mobile money natif (MaxiCash + Flutterwave) — dans un pays où la plupart des marketplaces africaines n'ont même pas de recherche full-text correcte. `clients/mobile` + `backend` proprement séparés, ça ne range pas juste NOURU : ça le rend **extractible**. Le jour où la structure cible existe, rien n'empêche de sortir NOURU comme produit autonome, sous licence, vendu à d'autres marketplaces d'Afrique francophone qui n'ont ni le budget ni le temps de construire un moteur CLIP + live commerce depuis zéro. Le module fidélité déjà en `src/tests/migrations/docs` proprement structuré est un signal : cette équipe sait packager quand elle veut. C'est un pattern reproductible, pas un accident.

**Le découpage `backend/` débloque une deuxième API sans le savoir.** Une fois que l'API mobile n'a plus trois copies dupliquées mais une source unique dans `backend/`, ce même backend devient vendable en marque blanche à d'autres commerçants congolais qui veulent juste « un site + une app » sans reconstruire le moteur de recherche IA ni le live commerce. Le dossier `desktop/` vide dans l'arborescence cible n'est pas un oubli à combler plus tard — c'est un signal que le propriétaire pense déjà multi-surface. Je pousserais plus loin : penser `clients/` comme pluriel dès maintenant, pas juste web/mobile/desktop mais **marque blanche par tenant**.

**Ce que la dockerisation débloque au-delà du déploiement propre** : un environnement reproductible en une commande, c'est la condition pour que Mandi forme d'autres devs au Children Coding Club ou chez iTivities *sur ce vrai projet en prod* — un cas d'usage pédagogique et un vivier de recrutement gratuit qu'il a déjà sous la main via ses deux autres casquettes. Le TODO documenté à chaque étape n'est pas de l'hygiène : c'est le prospectus qu'on montre à un investisseur ou à un co-fondateur technique pour prouver que le projet est gouvernable, pas juste codé.

### 3.4 L'Outsider

Le mot qui casse tout dans cette demande, c'est « simple ». Simple pour qui ? La personne qui a écrit `ajax_filtre_boutique_premium4.php` à côté de `1.php` et `X.php` a un modèle mental qui n'a rien à voir avec `docs/clients/backend/assets`. Réorganiser sans d'abord établir *qui lit quoi et pour quoi faire* revient à ranger une pièce en feu par couleur de meuble.

Les catégories proposées ne tiennent pas :

**`assets/`** est un panier fourre-tout qui va absorber le CSV de géoloc de 335 Mo, les 90 Mo de dumps SQL, l'APK, l'installateur Rust — des choses qui n'ont rien en commun sinon « pas du code ». Un dump de base de données n'est pas un « asset partagé », c'est une sauvegarde, potentiellement avec des données de production sensibles, potentiellement à exclure du dépôt entièrement.

**`backend/`** au singulier suppose une seule API. Rien ne dit si `livekit/`, `livekite/`, `chat_server/` (vide) et `nouru_/` (3,3 Go, 85 % du total, jamais expliqué ce que c'est) sont des services séparés, des sous-modules du backend, ou des trucs morts. Personne ne sait ce qu'est `nouru_/`. C'est la question qui devrait bloquer tout le reste, et elle n'est même pas posée.

**`clients/desktop/`** rangé au même niveau que web et mobile alors qu'il « n'existe pas encore » — ce n'est pas un dossier, c'est un vœu. Le mettre dans le plan de rangement mélange l'état réel et l'état désiré, ce qui va faire chercher des gens dans du vide plus tard.

Ce qui est tenu pour évident et ne l'est pas : que les 4 `recherche*.php` et les 3 `headers*.php` peuvent être triés par un humain qui devine lequel est « le bon » sans lire le code de production qui tourne actuellement. Si `recherche_intelligent.php` n'est pas celui appelé en prod, le déplacer casse peut-être un lien symbolique ou un include ailleurs — invisible dans un dossier sans historique git.

Sur l'ordre : dockeriser (étape 2) avant même de savoir ce qui compose l'app (étape 1 pas finie) est prématuré, mais le vrai problème est en amont — **il n'y a aucune étape 0** : identifier quel code tourne réellement en production, avant tout déplacement. Sans ça, « réorganiser » = deviner à l'aveugle sur un site marchand en direct.

### 3.5 L'Exécutant

Ordre proposé par le propriétaire : mauvais, dans cet ordre il coupe la prod.

**Ce qui casse tout si on suit l'ordre tel quel** : « restructurer les dossiers » en premier, sur une app en prod où les URL publiques sont des chemins de fichiers, sans un seul commit git — c'est un suicide sans filet. Bouger `boutique/`, la racine avec ses 142 scripts, ou les 3 copies divergentes d'API vers `backend/` casse instantanément tout lien externe, tout webhook de paiement, toute URL déjà indexée ou en cache mobile. Et comme il n'y a aucun historique git, une régression n'est même pas récupérable en 30 secondes — il faut la retrouver à la main dans 9 499 fichiers.

**Lundi matin, la vraie première action, ce n'est pas dans le plan proposé** : `git add -A && git commit -m "snapshot avant tout"`. Une commande, cinq minutes, et pour la première fois ce projet a un filet de sécurité. Sans ça, aucune étape suivante n'est raisonnable — restructurer, dockeriser ou toucher au cache sur un repo sans historique, c'est parier la prod sur le fait de ne jamais se tromper.

**Ensuite, avant toute restructuration** : couper le vrai risque immédiat — RCE de l'uploader 2010, identifiants admin en clair, clé Firebase en clair, root MySQL sans mot de passe dans 47 fichiers. Ça n'a rien à voir avec l'arborescence, mais c'est plus urgent que n'importe quelle réorganisation de dossiers. Ça se fait en parallèle du commit, même journée.

**Sur l'ordre du plan lui-même** :
1. Restructuration : pas en un bloc. Il faut d'abord un mapping ancien-chemin → nouveau-chemin, puis soit des redirections/symlinks côté Apache pour chaque URL publique déplacée, soit ne pas bouger ce qui est exposé publiquement (assets, endpoints appelés par le mobile) tant qu'il n'y a pas de proxy devant. Sinon l'appli mobile en prod (déjà buildée, 124 Mo d'APK) pointe vers des fichiers qui n'existent plus.
2. Dockeriser avant que la structure soit stable = doubler le travail (on dockerise deux fois).
3. Redis/temps réel avant que le legacy tienne debout = complexité ajoutée sur une base qui a encore 3 copies d'API divergentes et un `shell_exec` de Python à 30 endroits — non prioritaire.
4. Outillage dev en dernier alors que c'est justement ce qui manque le plus à UN développeur seul (tests, linter) : ça devrait venir bien plus tôt, pas après Docker et Redis.

**Estimation réaliste, un seul développeur, Windows/XAMPP** : commit + audit sécurité = 1 semaine. Dédup des 3 API + suppression des parasites (CSV 335 Mo, rustup-init.exe, dumps SQL) = 1-2 semaines. Restructuration réelle avec redirections = 3-4 semaines minimum, pas « une étape ». Docker = encore 2-3 semaines après que la structure soit stable. Total avant même de penser à Redis : 2 mois minimum, pas quelques sprints.

**Irréalisable en l'état** : dockeriser « chaque dossier » séparément — avec zéro autoloader et des includes en dur partout, ça n'a pas de sens technique, ça duplique la config PDO 900 fois dans des conteneurs isolés. Le « desktop » client qui n'existe pas encore n'a rien à faire dans ce chantier : c'est une distraction, pas une priorité.

---

## 4. Relecture croisée (tour 2, anonymisée)

### 4.1 Table d'anonymisation

L'ordre des lettres a été randomisé avant distribution, pour éviter tout biais de position ou de déférence envers un style de pensée.

| Lettre | Conseiller réel |
|---|---|
| **A** | L'Outsider |
| **B** | L'Exécutant |
| **C** | Le Contrarien |
| **D** | L'Expansionniste |
| **E** | Le Penseur Premiers Principes |

Chaque relecteur a reçu les cinq réponses sous forme anonymisée et trois questions : quelle réponse est la plus forte et pourquoi · laquelle a le plus gros angle mort et que lui manque-t-il · qu'est-ce que les cinq ont manqué.

### 4.2 Relecture par Le Contrarien

**1. La plus forte : E** *(Premiers Principes)*. Elle est la seule à contester la question elle-même plutôt que d'optimiser le plan proposé. Son point central — cinq systèmes hétérogènes partagent un même espace de noms/DB/exécutable sans frontière de processus, donc un `mv` de dossier est une opération syntaxique sur un problème sémantique — explique *pourquoi* B, C et même A restent au niveau tactique (commit, sécu, ordre) sans dire ce qu'il faut faire du fond : trancher, fichier par fichier, quelle version fait foi et quelle app survit. C'est la seule réponse qui rendrait les autres inutiles si on l'appliquait d'abord.

**2. Le plus gros angle mort : D** *(Expansionniste)*. Elle change complètement de registre (potentiel produit/business) sans jamais mentionner la RCE ouverte, le `shell_exec` ni le zéro-git — les faits les plus urgents du brief. Parler d'« extraire NOURU en marque blanche » pour un dépôt avec un uploader RCE de 2010 et des identifiants root en clair, c'est vendre l'étage avant d'avoir vérifié les fondations. Il lui manque toute hiérarchisation du risque : elle traite un système en danger actif comme un actif à valoriser.

**3. Ce que les cinq ont manqué** : aucune ne parle de **continuité de service pendant la transition** — comment restructurer/sécuriser une marketplace en prod avec des paiements mobile money actifs sans fenêtre de coupure ni plan de bascule utilisateur. Aucune ne mentionne la **conformité/protection des données** (dumps SQL, clé Firebase, RCE = risque de fuite de données clients congolais, potentiellement des obligations légales). Et aucune n'aborde le **facteur bus** : un seul dev sur 2,2 M de lignes et 5 systèmes — que se passe-t-il si cette personne est indisponible pendant la restructuration ?

### 4.3 Relecture par Le Penseur Premiers Principes

**1. La plus forte : C** *(Contrarien)*. Elle combine le diagnostic le plus précis (`shell_exec` avec chemins codés en dur, triple divergence chiffrée) et une séquence corrective concrète et actionnable : git init/commit → colmater les failles actives → identifier le code réel en prod → restructurer. B dit des choses justes (couper la prod, redirections Apache) mais reste dans le cadre « comment exécuter le plan proposé » ; C et E remettent le plan lui-même en cause, et C le fait sans sacrifier l'opérationnalité — elle donne un ordre exécutable dès demain matin, ce qu'E ne fait pas.

**2. Le plus gros angle mort : D** *(Expansionniste)*. Elle prend l'audit de dette technique et le retourne en pitch investisseur sans jamais mentionner la RCE, le zéro-git, ni les secrets en clair — comme si « extraire NOURU en marque blanche » était compatible avec un uploader de 2010 ouvert à tous. C'est un cadrage business intéressant plaqué sur un cadavre encore chaud : vendre en marque blanche un système avec root MySQL en clair dans 47 fichiers n'est pas une opportunité différée, c'est une responsabilité juridique immédiate. Il lui manque toute notion de risque bloquant.

**3. Ce que les cinq ont manqué** : aucune n'interroge la capacité réelle du propriétaire (dev solo, apparemment sous Windows/XAMPP selon B) à exécuter *n'importe laquelle* de ces séquences en parallèle de la prod qui tourne — ni le fait que « documentation et TODO à jour » est probablement un vœu pieux tant qu'un seul humain porte 3,92 Go de legacy. Aucune ne demande non plus : qui d'autre a accès à ce code, et est-ce qu'un audit de sécurité externe (pas juste du refactoring) est nécessaire vu l'exposition RCE déjà active — c'est-à-dire, la question de la divulgation/responsabilité, pas seulement de la correction.

### 4.4 Relecture par L'Expansionniste

**1. La plus forte : C** *(Contrarien)*. Elle est la seule à quantifier le mensonge de duplication (2 298 / 2 627 / 59 125 octets pour le même endpoint) et à en tirer la conclusion structurelle exacte : sans savoir laquelle tourne en prod, « restructurer » déplace une fiction. Elle pose une étape 0 non négociable (git init + commit) ET séquence correctement sécurité → identification → structure, sans jamais perdre de vue le risque concret. B est presque aussi forte mais son estimation « 2 mois » et son insistance sur les redirections Apache trahissent une focalisation exécution plutôt que diagnostic — utile mais seconde.

**2. Le plus gros angle mort : D** *(soit elle-même — le relecteur n'avait pas connaissance de la correspondance)*. Tout son raisonnement (« NOURU extractible », « marque blanche », « vivier de recrutement ») présuppose que la RCE ouverte de 2010 et les secrets en clair ne sont pas une urgence immédiate — elle ne les mentionne même pas. Vendre un produit qui a une porte ouverte activement exploitable aujourd'hui n'est pas un pitch investisseur, c'est un passif caché qui invalide toute la valorisation qu'elle construit. Elle répond à « quel est le potentiel » sans jamais répondre à « est-ce que ça tient debout ».

**3. Angle collectivement manqué** : personne ne parle des données de prod vivantes ni du sens business de la marketplace pendant la restructuration. Aucune réponse ne traite la question opérationnelle : le site est-il en trafic actif pendant ces semaines de travail ? Qui gère les commandes, paiements mobile money, et lives en cours pendant qu'on masse-déplace des fichiers ? Personne ne propose de staging/environnement miroir pour tester la restructuration sans toucher au live. Aussi absent : la question humaine — un seul dev peut-il porter ça seul, ou faut-il d'abord recruter/former quelqu'un avant de démêler 2,2 M de lignes ?

> *Note du président : ce cas est remarquable. L'Expansionniste, ne sachant pas qu'il relisait sa propre production, a désigné sa propre réponse comme portant le plus gros angle mort, et l'a formulé plus durement que les autres relecteurs. C'est exactement ce que l'anonymisation est censée produire.*

### 4.5 Relecture par L'Outsider

**1. La plus forte : E** *(Premiers Principes)*. Elle seule identifie le vrai objet du problème : ce n'est pas un désordre spatial mais cinq systèmes différents partageant namespace, base de données et exécutable PHP sans frontière de processus. Sa conclusion (« trancher, pas déplacer ») est actionnable et évite le piège où A, C, D restent : décrire brillamment le chaos sans dire ce que ça change concrètement à faire lundi.

**2. Le plus gros angle mort : D** *(Expansionniste)*. Elle transforme un audit de risque critique (RCE ouverte, credentials en clair, zéro filet git) en pitch business sur l'extractibilité de NOURU comme produit vendable. C'est un contresens de priorité : célébrer le potentiel commercial d'un système qui tourne avec un `root` MySQL sans mot de passe dans 47 fichiers, c'est ignorer qu'il n'y aura peut-être plus de produit à vendre après la prochaine fuite. Il lui manque toute notion d'urgence sécuritaire — elle ne mentionne même pas les failles que B et C traitent comme la priorité absolue.

**3. Ce que les cinq ont manqué** : personne ne parle des **utilisateurs actifs pendant l'opération** — comment communiquer une éventuelle interruption, ni d'un plan de rollback testé (pas juste « on a un commit »). Personne ne mentionne la **charge humaine** : un dev seul (implicite chez B) face à 2,2 M lignes et cinq systèmes — le vrai risque est l'épuisement ou l'erreur humaine en cours de route, pas seulement la RCE. Enfin, aucune réponse ne propose de **critère de succès mesurable** pour savoir quand « trancher » ou « sécuriser » est terminé avant de passer à l'étape suivante.

### 4.6 Relecture par L'Exécutant

**1. Réponse la plus forte : B** *(soit elle-même, sans le savoir)*. C'est la seule qui joint un diagnostic correct (l'ordre coupe la prod) à un chiffrage concret et actionnable — commande git précise, semaines par étape, et surtout la faille pratique que C et E ratent : dockeriser « chaque dossier » séparément duplique la config PDO sans autoloader. C et E ont raison sur le fond (git d'abord, trancher les triplets) mais restent au niveau du diagnostic ; B transforme ça en plan exécutable avec un ordre de bataille daté.

**2. Plus gros angle mort : D** *(Expansionniste)*. Elle esquive entièrement la question posée — RCE ouverte, root MySQL en clair, zéro filet git — pour vendre une histoire de valorisation produit. Parler d'extraire NOURU en marque blanche avant d'avoir fermé un uploader RCE de 2010, c'est conseiller de préparer un investisseur pendant que la maison brûle. Il lui manque toute notion de séquencement risque/effort ; elle traite une urgence de sécurité comme un non-sujet.

**3. Ce que les cinq ratent collectivement :**
- **Aucune ne chiffre le risque légal/réglementaire** : dumps de prod avec données clients + clé Firebase en clair, en RDC, sur une marketplace avec paiement mobile money — c'est une exposition réglementaire, pas juste technique.
- **Personne ne parle du bus factor** : un seul développeur sur 2,2 M lignes sans doc — que se passe-t-il s'il est indisponible une semaine ? C'est plus urgent que Redis.
- **Aucune ne propose de test de non-régression minimal** avant de toucher au code (même un smoke-test manuel des parcours critiques : achat, paiement, upload).
- **Personne ne questionne le « un seul dev » comme contrainte à lever** : embaucher/déléguer avant restructuration lourde change tout le calcul de B.

### 4.7 Dépouillement de la relecture

**Réponse la plus forte** — aucun consensus, et le partage est instructif :

| Désignée | Voix | Par |
|---|---|---|
| **C** (Contrarien) | 2 | Premiers Principes, Expansionniste |
| **E** (Premiers Principes) | 2 | Contrarien, Outsider |
| **B** (Exécutant) | 1 | Exécutant |

Le partage recoupe exactement la tension centrale du council : diagnostiquer juste (C, E) ou avancer vite (B).

**Plus gros angle mort** — unanimité :

| Désignée | Voix |
|---|---|
| **D** (Expansionniste) | **5 / 5** |

Les cinq relecteurs, y compris l'Expansionniste relisant sa propre réponse en aveugle, ont désigné le même angle mort : un raisonnement de valorisation produit construit sans mentionner une seule fois la RCE ouverte, les secrets en clair ou l'absence de filet git.

**Manques communs aux cinq réponses** — par fréquence de citation :

| Manque | Cité par |
|---|---|
| Continuité de service / environnement miroir / plan de bascule testé | 4 relecteurs sur 5 |
| Facteur bus / charge humaine du développeur unique | 4 sur 5 |
| Exposition des données et responsabilité réglementaire | 3 sur 5 |
| Absence de critère de fin mesurable | 2 sur 5 |
| Absence de test de non-régression, même manuel | 2 sur 5 |
| Le « un seul dev » comme contrainte à lever, pas à subir | 1 sur 5 |

---

## 5. Synthèse du président

### 5.1 Où le council est d'accord

**Mettre la restructuration en première place est le défaut du plan (4 conseillers sur 5, indépendamment).** Trois raisons données séparément, qui se recoupent : aucun retour arrière possible (zéro commit), sécurité repoussée de trois phases, duplications non tranchées qui seraient simplement déplacées.

**Trancher avant de déplacer (3 sur 5).** Personne ne sait laquelle des trois copies de l'API mobile tourne en production, ni lequel des quatre `recherche*.php` est actif. Ranger sans trancher, c'est « déplacer un mensonge dans une jolie arborescence ».

**« Dockeriser chaque dossier » n'a pas de sens technique (2 sur 5).** Sans autoloader et avec des `include` en chemin dur, un conteneur par dossier duplique la connexion PDO et la configuration dans chaque image. Ce qu'il faut isoler, ce sont les processus.

### 5.2 Où le council se divise

**Le rangement est-il utile, ou est-ce un habillage ?** Premiers Principes : opération syntaxique sur un problème sémantique, et une belle façade *décourage* l'audit qu'il faudrait continuer. L'Exécutant : le rangement est le prérequis pratique de Docker, des tests et de tout travail à plusieurs. Ils ne parlent pas du même horizon — le premier juge le résultat final, le second le chemin.

**Le client desktop : distraction ou signal ?** L'Exécutant et l'Outsider veulent le sortir du chantier (« ce n'est pas un dossier, c'est un vœu »). L'Expansionniste y voit la preuve d'une pensée multi-surface déjà à l'œuvre.

### 5.3 Angles morts détectés par la relecture

Voir §4.7. Le fait marquant est l'unanimité contre l'Expansionniste, et les cinq manques communs — dont trois (continuité de service, critère de fin, test de non-régression) sont directement corrigeables et ont été intégrés au plan.

### 5.4 La recommandation

**Garder les quatre phases. Changer leur ordre, et en insérer deux.**

Le plan du propriétaire n'est pas mauvais sur le fond : l'arborescence cible est saine et les quatre chantiers sont les bons. Le défaut est entièrement dans la séquence — et il est réparable.

- **Phase 0, Filet & vérité** (1 semaine, non négociable) : premier commit git, correctifs de sécurité, tests de fumée, environnement de recette, inventaire de ce qui tourne réellement.
- **Phase 1, Trancher** (2 semaines) : une version canonique par famille dupliquée, purge du mort, chaque arbitrage écrit dans un enregistrement de décision. C'est la réponse à l'objection de Premiers Principes : le rangement ne masque rien s'il est précédé d'une décision écrite.
- **Phase 2, Restructurer** (4 semaines) : ta phase 1, par vagues, avec carte de réécriture générée par l'opération.
- **Phase 3, Outillage** (3 semaines) : ta phase 4, remontée avant Docker.
- **Phase 4, Dockeriser** (3 semaines) : ta phase 2, cinq processus et non « chaque dossier ».
- **Phase 5, Redis** (3 semaines) : ta phase 3.

**Environ 16 semaines pour un développeur seul**, pas quelques sprints.

Le président s'écarte de la majorité sur un point : le rangement *doit* avoir lieu, contre l'avis de Premiers Principes. Mais sa mise en garde est intégrée sous forme de contrainte exécutoire — un enregistrement de décision par arbitrage, pour qu'aucun choix ne soit rendu invisible par le déplacement.

### 5.5 La première chose à faire

**Écrire le `.gitignore`, puis committer.**

```
git add -A
git commit -m "FEAT-000: état initial avant restructuration"
```

Cinq minutes de travail. Le `.gitignore` d'abord, sinon le commit avale 3,3 Go d'artefacts de build. Tant que ce commit n'existe pas, aucune autre étape n'est raisonnable : chacune serait un pari sur le fait de ne jamais se tromper, sur 9 499 fichiers, en production.

---

## 6. Traçabilité — ce que le council a changé dans le plan

| Apport du council | Origine | Intégration dans `PLAN_RESTRUCTURATION_KIMRAH.md` |
|---|---|---|
| Phase 0 avant tout | Contrarien + Exécutant (convergence) | §4, FEAT-000 à FEAT-005 — déclarée non négociable |
| Phase 1 « trancher » avant de ranger | Premiers Principes + Contrarien + Outsider | §5.1, FEAT-100 à FEAT-105 |
| Outillage remonté avant Docker | Exécutant | §5.3, Phase 3 |
| « Dockeriser chaque dossier » écarté au profit de cinq processus | Exécutant + Premiers Principes | §0 et §5.4 |
| `assets/` découpé en static / brand / media hors dépôt | Outsider | §2.1 |
| `backend/` avec frontières de processus internes | Outsider + Premiers Principes | §2.1 |
| Carte de réécriture générée par l'opération de déplacement | Exécutant | §3.1 |
| Le cas de l'APK déjà distribué avec URL en dur | Exécutant | §3.1 point 2, et §10 (risque critique) |
| Environnement de recette | relecture croisée (4/5) | FEAT-004 |
| Tests de fumée manuels avant toute modification | relecture croisée (2/5) | FEAT-003 — sans dépendance, exécutable immédiatement |
| Critère de fin mesurable | relecture croisée (2/5) | §6.3, définition de « terminé » en 5 conditions |
| Exposition des données, dimension de responsabilité | relecture croisée (3/5) | priorité de FEAT-001, FEAT-104 |
| Facteur bus | relecture croisée (4/5) | FEAT-005 (runbooks) + question ouverte Q7 |
| Sas `_legacy/` plutôt que suppression directe | Contrarien (esprit) + Outsider | §2.1 et FEAT-103 |
| `clients/desktop/` documenté comme vide et pourquoi | Outsider vs Expansionniste (désaccord tranché) | FEAT-206 + question ouverte Q5 |
| Piste d'extraction / réutilisation reportée en Phase 6 | Expansionniste, replacée dans le temps | FEAT-602 |

---

*Transcript produit le 9 septembre 2026. Méthodologie LLM Council d'Andrej Karpathy, adaptation Claude Code : cinq conseillers indépendants en parallèle, relecture croisée anonymisée avec correspondance randomisée, synthèse du président. Rapport visuel : `council-report-2026-09-09.html`. Plan issu de la délibération : `PLAN_RESTRUCTURATION_KIMRAH.md`.*
