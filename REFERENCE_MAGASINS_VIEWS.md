# 📋 Magasins.views.php - Structure Complète

## Vue d'Ensemble

Le fichier `views/Magasins.views.php` est la page web pour afficher les boutiques (Magasins) avec:
- Carte interactive (Leaflet/OpenStreetMap)
- Géolocalisation des utilisateurs
- Filtres de recherche (texte, type, pays, ville)
- Affichage dynamique des boutiques

## Structure du Fichier

### 1. Header & Navigations (Lignes 1-20)

```php
<?php require('partials/headers_.php'); ?>
<!-- Breadcrumb navigation -->
<nav class="breadcrumb-nav">
    <ul class="breadcrumb bb-no">
        <li><a href="demo1.html">Accueil</a></li>
        <li><a href="#">Vendeur</a></li>
        <li>Liste des magasins</li>
    </ul>
</nav>
```

### 2. Carte (Lignes 27-32)

```php
<div class="vendor-wcfm-map br-sm mb-6">
    <div class="google-map" id="googlemaps"></div>
</div>
```

**ID Important:** `googlemaps` - Conteneur pour Leaflet map JS

### 3. Formulaire de Filtrage (Lignes 34-97)

#### 3.1 Recherche Texte

```php
<div class="widget widget-search-form">
    <input type="text" 
           name="search" 
           class="form-control mb-2" 
           placeholder="Rechercher une boutique...">
</div>
```

**Paramètre:** `search` (string) → Filtre par nom boutique (LIKE)

#### 3.2 Filtrer par Type

```php
<div class="widget widget-filter">
    <h4 class="widget-title">Filter By Category</h4>
    <select name="type_boutique" class="form-control mb-2">
        <option value="">Tous les types</option>
        <?php
        $countries = $pdo->query(
            "SELECT * FROM type_boutique ORDER BY type_boutique_nom ASC"
        )->fetchAll();
        foreach ($countries as $country) {
            echo "<option value='{$country['id']}'>{$country['type_boutique_nom']}</option>";
        }
        ?>
    </select>
</div>
```

**Paramètre:** `type_boutique` (int) → ID du type de boutique
**Source BD:** Tbl `type_boutique` → Colonnes: `id`, `type_boutique_nom`

#### 3.3 Filtrer par Pays

```php
<div class="widget widget-filter">
    <h4 class="widget-title">Filter By Location</h4>
    <select name="pays" class="form-control mb-2">
        <option value="">Tous les pays</option>
        <?php
        $countries = $pdo->query(
            "SELECT * FROM tbl_country ORDER BY country_name ASC"
        )->fetchAll();
        foreach ($countries as $country) {
            echo "<option value='{$country['country_id']}'>{$country['country_name']}</option>";
        }
        ?>
    </select>
</div>
```

**Paramètre:** `pays` (int) → ID du pays (country_id)
**Source BD:** Tbl `tbl_country` → Colonnes: `country_id`, `country_name`

#### 3.4 Filtrer par Ville

```php
<input type="text" 
       name="ville" 
       class="form-control mb-2" 
       placeholder="Ville">
```

**Paramètre:** `ville` (string) → Filtre ville LIKE

#### 3.5 Bouton Filtrer

```php
<button type="submit" class="btn btn-primary btn-rounded w-100">
    Filtrer
</button>
```

### 4. Conteneur des Boutiques (Ligne 109)

```php
<div id="boutique-container" class="row cols-sm-2"></div>
```

**ID Important:** `boutique-container` - Où les cartes boutique sont injectées

### 5. AJAX Handler jQuery (Lignes 112-135)

```javascript
<script>
$(document).ready(function() {
    // Fonction pour charger les boutiques
    function loadBoutiques() {
        $.ajax({
            url: "fetch_boutiques.php",     // ← Backend endpoint
            type: "GET",
            data: $("#filter-form").serialize(),  // ← Envoi params filtres
            beforeSend: function() {
                $("#boutique-container").html("<p>Chargement...</p>");
            },
            success: function(data) {
                $("#boutique-container").html(data);  // ← Inject HTML
            }
        });
    }

    // Chargement initial
    loadBoutiques();

    // Sur changement formulaire
    $("#filter-form").on("submit", function(e) {
        e.preventDefault();
        loadBoutiques();
    });

    // Filtrage instantané
    $("#filter-form input, #filter-form select").on("change keyup", function() {
        loadBoutiques();
    });
});
</script>
```

**Flow:**
1. User change filter → Event déclenche `loadBoutiques()`
2. `$.ajax()` appelle `fetch_boutiques.php` + query params
3. Success → Injecte HTML retourné dans `#boutique-container`

### 6. Map & Géolocalisation JavaScript (Lignes 150-328)

#### 6.1 Initialisation Carte Leaflet

```javascript
// Initialiser carte Leaflet (OpenStreetMap)
var map = L.map('googlemaps').setView([initLatitude, initLongitude], 13);

// Tiles OpenStreetMap
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/">...'
}).addTo(map);
```

#### 6.2 Marqueur Utilisateur

```javascript
function showUserPosition(lat, lng, accuracy, label){
    if (userMarker) { map.removeLayer(userMarker); }
    
    userMarker = L.marker([lat, lng]).addTo(map)
        .bindPopup((label||'Vous êtes ici') + '<br>Lat: '+lat.toFixed(6)+', Lng: '+lng.toFixed(6)+'<br>Accuracy: '+(accuracy?accuracy.toFixed(1):'n/a')+' m');
    
    if (accuracy && !isNaN(accuracy)) {
        accuracyCircle = L.circle([lat, lng], { 
            radius: accuracy, 
            color: '#2b8cbe', 
            opacity:0.3, 
            fillOpacity:0.08 
        }).addTo(map);
    }
    
    userMarker.openPopup();
}
```

#### 6.3 Géolocalisation avec Retry (Sampling)

```javascript
var geoSamples = [];
var geoWatchId = null;
var geoMaxSamples = 6;              // Collecter max 6 samples
var geoDesiredAccuracy = 30;        // Meter - accepter si < 30m
var geoTimeoutMs = 10000;           // Timeout après 10s

function startGeoSampling(force){
    geoSamples = [];
    
    navigator.geolocation.watchPosition(
        function(p){
            // Colleter sample
            var sample = { 
                latitude: p.coords.latitude, 
                longitude: p.coords.longitude, 
                accuracy: p.coords.accuracy, 
                timestamp: p.timestamp 
            };
            geoSamples.push(sample);
            
            // Si bon sample, arrêter et centrer carte
            if (sample.accuracy <= geoDesiredAccuracy && geoSamples.length>=1) {
                stopGeoWatch();
                var best = pickBestSample();
                map.setView([best.latitude, best.longitude], 15);
                showUserPosition(best.latitude, best.longitude, best.accuracy);
            } else if (geoSamples.length >= geoMaxSamples || (Date.now()-startedAt) > geoTimeoutMs) {
                // Timeout - prendre le meilleur sample
                stopGeoWatch();
                var best = pickBestSample();
                map.setView([best.latitude, best.longitude], 15);
                showUserPosition(best.latitude, best.longitude, best.accuracy);
            }
        },
        function(err){
            console.warn('Geolocation error', err);
            // Fallback à position par défaut
            map.setView([initLatitude, initLongitude], 13);
        },
        { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
    );
}
```

#### 6.4 Panel Debug Géolocalisation

```javascript
// Crée un petit panel affichant:
// - Etat: initial, starting, collecting, good sample, stopped, error
// - Position actuelle (lat, lng)
// - Accuracy en mètres
// - Nombre de samples collectés
// - Bouton "Retry" pour relancer
```

#### 6.5 Contrôle "Locale" (Bouton Recentrer)

```javascript
var locateBtn = L.control({position: 'topright'});
locateBtn.onAdd = function(){
    var el = L.DomUtil.create('div','leaflet-bar leaflet-control');
    el.innerHTML = '<i class="fas fa-crosshairs"></i>';  // Icône compas
    L.DomEvent.on(el,'click', relocalize);  // Relancer géolocation
    return el;
};
locateBtn.addTo(map);
```

### 7. Session & Position Défaut (Lignes 151-168)

```php
<?php
// Position par défaut (NYC)
$defaultLat = 40.75198;
$defaultLng = -73.96978;

// Essayer charger from session
if (!empty($_SESSION['customer'])) {
    $sess = $_SESSION['customer'];
    if (!empty($sess['latitude']) && !empty($sess['longitude'])) {
        $userLat = $sess['latitude'];
        $userLng = $sess['longitude'];
        $userLabel = $sess['cust_name'] ?? $sess['cust_email'];
    }
}
?>

var initLatitude = <?php echo json_encode($userLat); ?>;
var initLongitude = <?php echo json_encode($userLng); ?>;
var initLabel = <?php echo json_encode($userLabel); ?>;
```

## Intégration avec API Mobile JSON

### Mapping vers `api_boutiques_mobile.php`

| Web Form | Paramètre API | Endpoint |
|----------|---------------|----------|
| `<input name="search">` | `?search=...` | `/api/endpoints/php/api_boutiques_mobile.php` |
| `<select name="type_boutique">` | `?type_boutique=...` | ↑ |
| `<select name="pays">` | `?pays=...` | ↑ |
| `<input name="ville">` | `?ville=...` | ↑ |

### Réponse API JSON Attendue

```json
{
  "success": true,
  "filters": {
    "types": [
      {"id": 1, "name": "Électronique"},
      {"id": 2, "name": "Mode"}
    ],
    "countries": [
      {"id": 1, "name": "République Démocratique du Congo"},
      {"id": 2, "name": "Kenya"}
    ]
  },
  "boutiques": [
    {
      "id": 10,
      "name": "TechMart Kinshasa",
      "type_name": "Électronique",
      "city": "Kinshasa",
      "country_name": "République Démocratique du Congo",
      "products": 45,
      "rating": 4.5,
      "reviews": 23
    }
  ]
}
```

## Éléments Clés pour Migration App Mobile

### À Réutiliser

✅ Noms de paramètres filtres:
```
search, type_boutique, pays, ville
```

✅ Sources de données BD:
```
type_boutique (table) - pour dropdown types
tbl_country (table) - pour dropdown pays
```

✅ Logique géolocalisation:
```
navigator.geolocation.watchPosition()
- Collecte multiple samples
- Filtre par accuracy
- Retry mechanism
- Panel debug optionnel
```

### À Adapter

⚠️ `fetch_boutiques.php` → `api_boutiques_mobile.php`
- Web: Retourne HTML (cartes boutique)
- Mobile: Retourne JSON structuré

⚠️ Carte Leaflet vs React Native Maps
- Web: Leaflet (OpenStreetMap)
- Mobile: expo-location + react-native-maps (ou MapViewProps Expo)

⚠️ Injection DOM vs State React
- Web: `$("#boutique-container").html(data)`
- Mobile: `setState(boutiques)` → `<FlatList data={boutiques}>`

## Fichiers Associés

- **`fetch_boutiques.php`** - Endpoint web (retourne HTML)
- **`api/endpoints/php/api_boutiques_mobile.php`** - Endpoint API JSON mobile
- **`nouru_/app/src/screens/HomeScreen.tsx`** - Page Magasin React Native (implements filtres + affichage)

---

**Document:** Magasins.views.php - Réference Complète  
**Date:** 15 avril 2026  
**Statut:** ✅ Documenté
