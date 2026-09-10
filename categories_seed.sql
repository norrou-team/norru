-- =====================================================================
--  categories_seed.sql
--  Arbre infini de catégories (parent_id) — 16 racines + branches d'exemple
--  Convention IDs : racines 1..16 ; enfants 100+ ; petits-enfants 1000+ ; feuilles 10000+
--  is_leaf = 1 UNIQUEMENT sur les nœuds terminaux (publiables)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE categories;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1) RACINES (niveau 1) — alignées 1:1 avec type_boutique
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 ( 1, NULL, 'Mode & Habillement',                'mode-habillement',          1, 0,  1),
 ( 2, NULL, 'Chaussures, Sacs & Accessoires',    'chaussures-sacs',           1, 0,  2),
 ( 3, NULL, 'Luxe & Premium',                    'luxe-premium',              1, 0,  3),
 ( 4, NULL, 'Beauté, Santé & Bien-être',         'beaute-sante',              1, 0,  4),
 ( 5, NULL, 'High-Tech & Électronique',          'hightech-electronique',     1, 0,  5),
 ( 6, NULL, 'Maison, Mobilier & Cuisine',        'maison-mobilier',           1, 0,  6),
 ( 7, NULL, 'Bricolage & Équipements',           'bricolage-equipements',     1, 0,  7),
 ( 8, NULL, 'Sport & Fitness',                   'sport-fitness',             1, 0,  8),
 ( 9, NULL, 'Loisirs, Culture & Création',       'loisirs-culture',           1, 0,  9),
 (10, NULL, 'Alimentation & Produits Gourmets',  'alimentation',              1, 0, 10),
 (11, NULL, 'Enfants & Jouets',                  'enfants-jouets',            1, 0, 11),
 (12, NULL, 'Automobile & Accessoires',          'automobile',                1, 0, 12),
 (13, NULL, 'Animaux & Accessoires',             'animaux',                   1, 0, 13),
 (14, NULL, 'Éco-responsable & Durable',         'eco-durable',               1, 0, 14),
 (15, NULL, 'Fournitures & Bureau',              'bureau',                    1, 0, 15),
 (16, NULL, 'Boutique Généraliste',              'generaliste',               1, 0, 16);

-- ---------------------------------------------------------------------
-- 2) MODE & HABILLEMENT (racine 1)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (100, 1, 'Homme',  'mode-homme',  2, 0, 1),
 (101, 1, 'Femme',  'mode-femme',  2, 0, 2),
 (102, 1, 'Enfant', 'mode-enfant', 2, 0, 3);

-- Homme niveau 3
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1000, 100, 'Hauts',          'mode-h-hauts',  3, 0, 1),
 (1001, 100, 'Bas',             'mode-h-bas',    3, 0, 2),
 (1002, 100, 'Sous-vêtements',  'mode-h-sv',     3, 0, 3),
 (1003, 100, 'Vestes & Manteaux','mode-h-vestes',3, 0, 4);

-- Homme feuilles
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (10000, 1000, 'T-shirts', 'mode-h-tshirts', 4, 1, 1),
 (10001, 1000, 'Polos',    'mode-h-polos',   4, 1, 2),
 (10002, 1000, 'Chemises', 'mode-h-chemises',4, 1, 3),
 (10003, 1000, 'Pulls',    'mode-h-pulls',   4, 1, 4),
 (10010, 1001, 'Jeans',    'mode-h-jeans',   4, 1, 1),
 (10011, 1001, 'Pantalons','mode-h-pantalons',4, 1, 2),
 (10012, 1001, 'Shorts',   'mode-h-shorts',  4, 1, 3),
 (10020, 1002, 'Boxers',   'mode-h-boxers',  4, 1, 1),
 (10021, 1002, 'Chaussettes','mode-h-chaussettes',4, 1, 2),
 (10030, 1003, 'Vestes',   'mode-h-vestes-l',4, 1, 1),
 (10031, 1003, 'Manteaux', 'mode-h-manteaux',4, 1, 2);

-- Femme niveau 3
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1100, 101, 'Hauts',          'mode-f-hauts',   3, 0, 1),
 (1101, 101, 'Bas',             'mode-f-bas',     3, 0, 2),
 (1102, 101, 'Robes',           'mode-f-robes',   3, 0, 3),
 (1103, 101, 'Lingerie',        'mode-f-lingerie',3, 0, 4);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (11000, 1100, 'T-shirts',  'mode-f-tshirts',  4, 1, 1),
 (11001, 1100, 'Blouses',   'mode-f-blouses',  4, 1, 2),
 (11010, 1101, 'Jupes',     'mode-f-jupes',    4, 1, 1),
 (11011, 1101, 'Pantalons', 'mode-f-pantalons',4, 1, 2),
 (11020, 1102, 'Robes courtes','mode-f-robes-c',4, 1, 1),
 (11021, 1102, 'Robes longues','mode-f-robes-l',4, 1, 2),
 (11030, 1103, 'Soutiens-gorge','mode-f-sg',   4, 1, 1),
 (11031, 1103, 'Culottes',  'mode-f-culottes', 4, 1, 2);

-- Enfant feuilles directes
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1200, 102, 'Garçon (3-12 ans)', 'mode-e-garcon', 3, 1, 1),
 (1201, 102, 'Fille (3-12 ans)',  'mode-e-fille',  3, 1, 2),
 (1202, 102, 'Bébé (0-2 ans)',    'mode-e-bebe',   3, 1, 3);

-- ---------------------------------------------------------------------
-- 3) CHAUSSURES, SACS & ACCESSOIRES (racine 2)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (200, 2, 'Chaussures',  'csa-chaussures', 2, 0, 1),
 (201, 2, 'Sacs',         'csa-sacs',       2, 0, 2),
 (202, 2, 'Accessoires',  'csa-accessoires',2, 0, 3);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (2000, 200, 'Baskets',  'csa-baskets',  3, 1, 1),
 (2001, 200, 'Bottes',   'csa-bottes',   3, 1, 2),
 (2002, 200, 'Sandales', 'csa-sandales', 3, 1, 3),
 (2003, 200, 'Mocassins','csa-mocassins',3, 1, 4),
 (2010, 201, 'Sacs à main','csa-sm',     3, 1, 1),
 (2011, 201, 'Sacs à dos', 'csa-sd',     3, 1, 2),
 (2012, 201, 'Portefeuilles','csa-portef',3, 1, 3),
 (2020, 202, 'Ceintures', 'csa-ceintures',3, 1, 1),
 (2021, 202, 'Lunettes',  'csa-lunettes', 3, 1, 2),
 (2022, 202, 'Bijoux fantaisie','csa-bij',3, 1, 3),
 (2023, 202, 'Montres',   'csa-montres',  3, 1, 4),
 (2024, 202, 'Chapeaux',  'csa-chapeaux', 3, 1, 5);

-- ---------------------------------------------------------------------
-- 4) LUXE & PREMIUM (racine 3)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (300, 3, 'Mode luxe',          'lux-mode',     2, 1, 1),
 (301, 3, 'Maroquinerie luxe',  'lux-maroq',    2, 1, 2),
 (302, 3, 'Bijouterie',         'lux-bijou',    2, 1, 3),
 (303, 3, 'Horlogerie',         'lux-horlog',   2, 1, 4),
 (304, 3, 'Parfums de niche',   'lux-parfums',  2, 1, 5);

-- ---------------------------------------------------------------------
-- 5) BEAUTÉ, SANTÉ & BIEN-ÊTRE (racine 4)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (400, 4, 'Maquillage',     'bs-maquillage', 2, 0, 1),
 (401, 4, 'Soins visage',   'bs-visage',     2, 0, 2),
 (402, 4, 'Soins corps',    'bs-corps',      2, 0, 3),
 (403, 4, 'Cheveux',        'bs-cheveux',    2, 0, 4),
 (404, 4, 'Parfums',        'bs-parfums',    2, 0, 5),
 (405, 4, 'Pharmacie & Para','bs-pharma',    2, 0, 6),
 (406, 4, 'Bien-être',      'bs-bienetre',   2, 0, 7);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (4000, 400, 'Rouges à lèvres', 'bs-rouge',     3, 1, 1),
 (4001, 400, 'Mascaras',         'bs-mascara',   3, 1, 2),
 (4002, 400, 'Fonds de teint',   'bs-fdt',       3, 1, 3),
 (4010, 401, 'Crèmes hydratantes','bs-cremes',   3, 1, 1),
 (4011, 401, 'Sérums',           'bs-serums',    3, 1, 2),
 (4020, 402, 'Gels douche',      'bs-gd',        3, 1, 1),
 (4021, 402, 'Laits corps',      'bs-lc',        3, 1, 2),
 (4030, 403, 'Shampoings',       'bs-shamp',     3, 1, 1),
 (4031, 403, 'Après-shampoings', 'bs-as',        3, 1, 2),
 (4040, 404, 'Eau de parfum',    'bs-edp',       3, 1, 1),
 (4041, 404, 'Eau de toilette',  'bs-edt',       3, 1, 2),
 (4050, 405, 'Compléments alimentaires','bs-comp',3, 1, 1),
 (4051, 405, 'Premiers soins',   'bs-soins',     3, 1, 2),
 (4060, 406, 'Aromathérapie',    'bs-aroma',     3, 1, 1),
 (4061, 406, 'Massage',          'bs-massage',   3, 1, 2);

-- ---------------------------------------------------------------------
-- 6) HIGH-TECH & ÉLECTRONIQUE (racine 5)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (500, 5, 'Téléphonie',     'ht-tel',     2, 0, 1),
 (501, 5, 'Informatique',   'ht-info',    2, 0, 2),
 (502, 5, 'Audio & Vidéo',  'ht-av',      2, 0, 3),
 (503, 5, 'Photo',          'ht-photo',   2, 0, 4),
 (504, 5, 'Gaming',         'ht-gaming',  2, 0, 5),
 (505, 5, 'Objets connectés','ht-iot',    2, 0, 6);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (5000, 500, 'Smartphones',     'ht-smart',     3, 1, 1),
 (5001, 500, 'Tablettes',       'ht-tab',       3, 1, 2),
 (5002, 500, 'Accessoires téléphone','ht-acc-tel',3, 1, 3),
 (5010, 501, 'Ordinateurs portables','ht-laptop',3, 1, 1),
 (5011, 501, 'Ordinateurs fixes','ht-desktop',  3, 1, 2),
 (5012, 501, 'Composants PC',   'ht-comp',      3, 1, 3),
 (5013, 501, 'Périphériques',   'ht-peri',      3, 1, 4),
 (5020, 502, 'Casques & Écouteurs','ht-casques',3, 1, 1),
 (5021, 502, 'Enceintes',       'ht-enc',       3, 1, 2),
 (5022, 502, 'TV & Vidéoprojecteurs','ht-tv',   3, 1, 3),
 (5030, 503, 'Appareils photo', 'ht-app-photo', 3, 1, 1),
 (5031, 503, 'Drones',          'ht-drones',    3, 1, 2),
 (5040, 504, 'Consoles',        'ht-consoles',  3, 1, 1),
 (5041, 504, 'Jeux vidéo',      'ht-jv',        3, 1, 2),
 (5042, 504, 'Manettes',        'ht-manettes',  3, 1, 3),
 (5050, 505, 'Montres connectées','ht-watch',   3, 1, 1),
 (5051, 505, 'Domotique',       'ht-domo',      3, 1, 2);

-- ---------------------------------------------------------------------
-- 7) MAISON, MOBILIER & CUISINE (racine 6)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (600, 6, 'Mobilier',        'mc-mobilier',  2, 0, 1),
 (601, 6, 'Décoration',      'mc-deco',      2, 0, 2),
 (602, 6, 'Cuisine',         'mc-cuisine',   2, 0, 3),
 (603, 6, 'Linge de maison', 'mc-linge',     2, 0, 4),
 (604, 6, 'Électroménager',  'mc-em',        2, 0, 5);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (6000, 600, 'Canapés',          'mc-canapes',  3, 1, 1),
 (6001, 600, 'Tables',           'mc-tables',   3, 1, 2),
 (6002, 600, 'Chaises',          'mc-chaises',  3, 1, 3),
 (6003, 600, 'Lits',             'mc-lits',     3, 1, 4),
 (6010, 601, 'Tableaux',         'mc-tab',      3, 1, 1),
 (6011, 601, 'Luminaires',       'mc-lum',      3, 1, 2),
 (6012, 601, 'Tapis',            'mc-tapis',    3, 1, 3),
 (6020, 602, 'Ustensiles',       'mc-ust',      3, 1, 1),
 (6021, 602, 'Vaisselle',        'mc-vais',     3, 1, 2),
 (6022, 602, 'Casseroles',       'mc-cas',      3, 1, 3),
 (6030, 603, 'Draps',            'mc-draps',    3, 1, 1),
 (6031, 603, 'Serviettes',       'mc-serv',     3, 1, 2),
 (6040, 604, 'Réfrigérateurs',   'mc-frigo',    3, 1, 1),
 (6041, 604, 'Lave-linge',       'mc-ll',       3, 1, 2),
 (6042, 604, 'Petit électroménager','mc-pem',   3, 1, 3);

-- ---------------------------------------------------------------------
-- 8) BRICOLAGE & ÉQUIPEMENTS (racine 7)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (700, 7, 'Outillage manuel',    'br-manuel',  2, 1, 1),
 (701, 7, 'Outillage électrique','br-elec',    2, 1, 2),
 (702, 7, 'Quincaillerie',       'br-quin',    2, 1, 3),
 (703, 7, 'Peinture & Enduits',  'br-peint',   2, 1, 4),
 (704, 7, 'Plomberie',           'br-plomb',   2, 1, 5),
 (705, 7, 'Électricité',         'br-elect',   2, 1, 6),
 (706, 7, 'Jardinage',           'br-jardin',  2, 1, 7);

-- ---------------------------------------------------------------------
-- 9) SPORT & FITNESS (racine 8)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (800, 8, 'Vêtements de sport',  'sp-vet',     2, 0, 1),
 (801, 8, 'Équipements fitness', 'sp-fit',     2, 0, 2),
 (802, 8, 'Sports collectifs',   'sp-col',     2, 0, 3),
 (803, 8, 'Outdoor & Randonnée', 'sp-out',     2, 0, 4),
 (804, 8, 'Nutrition sportive',  'sp-nut',     2, 1, 5);

INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (8000, 800, 'Tenues homme',  'sp-vet-h',  3, 1, 1),
 (8001, 800, 'Tenues femme',  'sp-vet-f',  3, 1, 2),
 (8010, 801, 'Haltères',      'sp-halt',   3, 1, 1),
 (8011, 801, 'Tapis de yoga', 'sp-yoga',   3, 1, 2),
 (8012, 801, 'Vélos d\'appartement','sp-velo',3, 1, 3),
 (8020, 802, 'Football',      'sp-foot',   3, 1, 1),
 (8021, 802, 'Basketball',    'sp-bask',   3, 1, 2),
 (8022, 802, 'Tennis',        'sp-tennis', 3, 1, 3),
 (8030, 803, 'Tentes',        'sp-tente',  3, 1, 1),
 (8031, 803, 'Sacs de couchage','sp-sac',  3, 1, 2);

-- ---------------------------------------------------------------------
-- 10) LOISIRS, CULTURE & CRÉATION (racine 9)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (900, 9, 'Livres',            'lc-livres',     2, 1, 1),
 (901, 9, 'Musique & Vinyles', 'lc-musique',    2, 1, 2),
 (902, 9, 'Films & Séries',    'lc-films',      2, 1, 3),
 (903, 9, 'Loisirs créatifs',  'lc-creatifs',   2, 1, 4),
 (904, 9, 'Instruments de musique','lc-instr',  2, 1, 5),
 (905, 9, 'Art & Collection',  'lc-art',        2, 1, 6);

-- ---------------------------------------------------------------------
-- 11) ALIMENTATION & PRODUITS GOURMETS (racine 10)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1010, 10, 'Épicerie salée',  'al-salee',  2, 1, 1),
 (1011, 10, 'Épicerie sucrée', 'al-sucree', 2, 1, 2),
 (1012, 10, 'Boissons',         'al-bois',   2, 1, 3),
 (1013, 10, 'Vins & Spiritueux','al-vins',   2, 1, 4),
 (1014, 10, 'Frais & Surgelés', 'al-frais',  2, 1, 5),
 (1015, 10, 'Bio & Diététique', 'al-bio',    2, 1, 6);

-- ---------------------------------------------------------------------
-- 12) ENFANTS & JOUETS (racine 11)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1110, 11, 'Jouets 0-3 ans',  'ej-03',   2, 1, 1),
 (1111, 11, 'Jouets 3-8 ans',  'ej-38',   2, 1, 2),
 (1112, 11, 'Jouets 8+',        'ej-8p',   2, 1, 3),
 (1113, 11, 'Puériculture',     'ej-puer', 2, 1, 4),
 (1114, 11, 'Jeux éducatifs',   'ej-edu',  2, 1, 5),
 (1115, 11, 'Jeux de société',  'ej-jds',  2, 1, 6);

-- ---------------------------------------------------------------------
-- 13) AUTOMOBILE & ACCESSOIRES (racine 12)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1210, 12, 'Pièces auto',      'au-pieces',  2, 1, 1),
 (1211, 12, 'Pneus',             'au-pneus',  2, 1, 2),
 (1212, 12, 'Accessoires intérieur','au-int', 2, 1, 3),
 (1213, 12, 'Accessoires extérieur','au-ext', 2, 1, 4),
 (1214, 12, 'Entretien & Lavage','au-ent',    2, 1, 5),
 (1215, 12, 'Moto & Scooter',    'au-moto',   2, 1, 6);

-- ---------------------------------------------------------------------
-- 14) ANIMAUX & ACCESSOIRES (racine 13)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1310, 13, 'Chien',     'an-chien',  2, 1, 1),
 (1311, 13, 'Chat',       'an-chat',  2, 1, 2),
 (1312, 13, 'Oiseaux',    'an-ois',   2, 1, 3),
 (1313, 13, 'Rongeurs',   'an-rong',  2, 1, 4),
 (1314, 13, 'Aquariophilie','an-aqua',2, 1, 5);

-- ---------------------------------------------------------------------
-- 15) ÉCO-RESPONSABLE & DURABLE (racine 14)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1410, 14, 'Zéro déchet',      'ec-zd',    2, 1, 1),
 (1411, 14, 'Hygiène durable',  'ec-hyg',   2, 1, 2),
 (1412, 14, 'Mode éthique',     'ec-mode',  2, 1, 3),
 (1413, 14, 'Maison écologique','ec-maison',2, 1, 4),
 (1414, 14, 'Reconditionné',    'ec-recond',2, 1, 5);

-- ---------------------------------------------------------------------
-- 16) FOURNITURES & BUREAU (racine 15)
-- ---------------------------------------------------------------------
INSERT INTO categories (id, parent_id, nom, slug, niveau, is_leaf, ordre) VALUES
 (1510, 15, 'Papeterie',        'bu-pap',    2, 1, 1),
 (1511, 15, 'Mobilier de bureau','bu-mob',   2, 1, 2),
 (1512, 15, 'Imprimantes & Consommables','bu-imp',2, 1, 3),
 (1513, 15, 'Rangement bureau', 'bu-rang',   2, 1, 4),
 (1514, 15, 'Fournitures scolaires','bu-sco',2, 1, 5);

-- ---------------------------------------------------------------------
-- 17) BOUTIQUE GÉNÉRALISTE (racine 16) — pas de sous-cat propre :
--     les boutiques de type "généraliste" obtiennent l'accès à TOUTES
--     les autres racines via type_boutique_categories (voir seed pivot).
-- ---------------------------------------------------------------------
