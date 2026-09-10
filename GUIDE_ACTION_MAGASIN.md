# 🚀 Guide Résolution - "Network Request Failed" sur Page Magasin

## Problème Signalé

```
❌ Page Magasin dans l'app mobile:
   - "network request failed"
   - Carte affiche rien
   - Boutiques ne s'affichent pas
```

## Diagnostic

**Cause:** L'app essaie de se connecter au serveur XAMPP avec une mauvaise adresse IP.

**Ancien flux (broken):**
```
App → http://192.168.1.36/00/htdocs/EVANTO/KIMRAH/api/...
        ↑ Cette IP probablement incorrecte
```

## Solution Implémentée

### ✅ 3 Fichiers Créés

1. **`src/config/server.ts`**
   - Gère la config IP serveur
   - Persiste dans AsyncStorage
   - Fonction test connexion

2. **`src/screens/ApiConfigScreen.tsx`**
   - Écran UI pour configurer l'IP
   - Test connexion avant sauvegarde
   - Affiche URL construite

3. **`src/context/ApiContext.ts`**
   - Context React pour access global
   - Charge config au démarrage
   - Fourni `buildUrl()` helper

### ✅ 1 Fichier Modifié

4. **`src/config/api.ts`**
   - Ajout commentaires
   - Compatible avec config serveur

### ✅ 3 Fichiers Backend

5. **`api/.htaccess`** (NOUVEAU)
   - Permissions Apache sur dossier api/endpoints/php

6. **`api/endpoints/php/` (DÉJÀ EXISTANT)**
   - 16 fichiers endpoints centralisés
   - Tous les chemins PHP corrigés pour fonctionner depuis le nouveau dossier

## Nouveau Flux (Fixed)

```
App Launch
  ↓
ApiProvider loads config from AsyncStorage
  ↓
Config: hostname="192.168.1.X", port=80, basePath="/00/htdocs/EVANTO/KIMRAH"
  ↓
User opens Magasin tab
  ↓
App calls: apiGetJson("/api/endpoints/php/api_boutiques_mobile.php?search=...&type_boutique=...&pays=...&ville=...")
  ↓
ApiContext.buildUrl() constructs: "http://192.168.1.X:80/00/htdocs/EVANTO/KIMRAH/api/endpoints/php/api_boutiques_mobile.php?..."
  ↓
Fetch succeeds ✓
  ↓
JSON parsed: {success: true, filters: {...}, boutiques: [...]}
  ↓
HomeScreen renders Magasin section with:
  - Map showing user location + boutiques
  - Filter controls (search, type, country, city)
  - List of boutiques
```

## Actions Requises (Immédiatement)

### Étape 1️⃣: Pré-requis (5 min)

```bash
cd nouru_/app

# Vérifier que la dépendance est installée
npm list @react-native-async-storage/async-storage

# Si pas trouvé, installer:
npm install @react-native-async-storage/async-storage
npx expo install
```

### Étape 2️⃣: Intégrer ApiProvider (2 min)

Localiser votre **App.tsx** ou **main entry file**, ajouter:

```tsx
// Haut du fichier - ajout import
import { ApiProvider } from "./src/context/ApiContext";

// Dans le composant App - wrap principale navigation
export default function App() {
  return (
    <ApiProvider>  {/* ← AJOUT CETTE LIGNE */}
      {/* Existing Auth/Navigation wrappers */}
      <AuthContext.Provider value={authValue}>
        <NavigationContainer>
          {/* ... stacks ... */}
        </NavigationContainer>
      </AuthContext.Provider>
    </ApiProvider>
  );
}
```

### Étape 3️⃣: Ajouter ApiConfigScreen à Navigation (5 min)

**Option A: Via Drawer** (Recommandé = visible)

```tsx
// Dans votre Drawer Navigator
<Drawer.Screen 
  name="ApiConfig" 
  component={ApiConfigScreen}
  options={{
    drawerLabel: "⚙️ Config Serveur API",
    title: "Configuration du Serveur"
  }}
/>
```

**Option B: Via Stack** (Si vous avez un Settings stack)

```tsx
<SettingsStack.Screen 
  name="ApiConfig" 
  component={ApiConfigScreen}
  options={{ title: "Config Api" }}
/>
```

## Utilisation - Premier Lancement

### Scénario: La Page Magasin Affiche "Network Request Failed"

1. **Ouvrir l'app** → Voir l'erreur sur Magasin tab
2. **Aller à Settings/Drawer** → Toucher **"⚙️ Config Serveur API"**
3. **ApiConfigScreen s'ouvre** → Affiche formulaire config
4. **Trouver votre IP:**
   - Sur PC serveur XAMPP → Ouvrir PowerShell → Taper `ipconfig`
   - Cherchez: `IPv4 Address: 192.168.X.X` ou `10.X.X.X`
5. **Dans l'app** → Entrer l'IP trouvée
   - Ex: `192.168.1.50` (si c'est votre adresse)
6. **Cliquer "Tester la connexion"**
   - ✓ `Succès - Serveur accessible et fonctionnant` → Continuer étape 7
   - ✗ `Erreur réseau: ...` → Vérifier IP, pare-feu, XAMPP statut
7. **Cliquer "Enregistrer"** → Config sauvegardée
8. **Fermer l'écran** → Retourner au Magasin tab
9. **Magasin se rafraîchit** → Boutiques s'affichent ✓

## Vérification Post-Configuration

### Checklist

```
☐ ApiProvider enveloppe App.tsx (pas d'erreur au démarrage)
☐ ApiConfigScreen accessible via Settings/Drawer
☐ Test connexion dans ApiConfigScreen → ✓ Succès (si IP correcte)
☐ Magasin tab affiche boutiques
☐ Redémarrer app → Boutiques persistent (config dans AsyncStorage)
☐ Filtre recherche/type/pays/ville fonctionne
```

### Test Supplémentaire

Pour tester l'endpoint directement (sans app):

1. **Ouvrir navigateur** sur votre PC serveur
2. **Visiter:** `http://192.168.1.50/00/htdocs/EVANTO/KIMRAH/api/endpoints/php/api_boutiques_mobile.php?limit=1`
   - Remplacer `192.168.1.50` par votre IP réelle
3. **Vous devriez voir du JSON** avec `"success": true`
4. **Si erreur:**
   - Vérif que XAMPP Apache est actif (vert)
   - Vérif que le chemin existe: `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\api\endpoints\php\`

## Support & Troubleshooting

### "ApiContext must be used within ApiProvider"

→ ApiProvider n'enveloppe pas votre navigation  
→ Solution: Vérifiez app.tsx, ApiProvider doit être parent de tous les Stacks

### "Cannot find module '@react-native-async-storage'"

→ Dépendance pas installée  
→ Solution: `npm install @react-native-async-storage/async-storage && npx expo install`

### ApiConfigScreen affiche toujours "192.168.1.36"

→ AsyncStorage load avec delay  
→ Solution: Attendre 2s, ou naviguer ailleurs et revenir

### "Erreur réseau (vérifiez l'url API / reseau)"

→ IP incorrecte OU XAMPP Apache arrêté OU Pare-feu bloque  
→ Solution:
  1. Vérifier IP serveur: `ipconfig` sur PC
  2. Vérifier XAMPP: Voir Apache en vert dans XAMPP Control Panel
  3. Tester depuis PC: Visiter `http://192.168.X.X/...` dans navigateur
  4. Téléphone/émulateur sur même réseau WiFi que PC

### "Boutiques liste vide"

→ API fonctionne (test connexion ✓) mais pas de boutiques en BDD  
→ Solution:
  1. Vérifier BD: Visiter phpMyAdmin → tbl_boutiques → Voir si données
  2. Vérifier filters: Relancer sans filtres (todos los campos vacíos)

## Fichiers Documentation

| Document | Contenu |
|----------|---------|
| **[DIAGNOSTIC_NETWORK_MAGASIN.md](./DIAGNOSTIC_NETWORK_MAGASIN.md)** | Diagnostique détaillé & 3 options config |
| **[INSTALLATION_API_CONFIG.md](./INSTALLATION_API_CONFIG.md)** | Installation step-by-step & intégration code |
| **[REFERENCE_MAGASINS_VIEWS.md](./REFERENCE_MAGASINS_VIEWS.md)** | Décomposition complète du fichier web Magasins.views.php |
| **[RESTRUCTURATION_API_ENDPOINTS.md](./RESTRUCTURATION_API_ENDPOINTS.md)** | Historique restructuration dossiers api/ |

## Prochaines Étapes (Optionnel)

Après que Magasin fonctionne:

1. **Migration complète Fournisseurs/Dashboard** à endpoint registry
2. **Interface web Magasins.views.php** → Mettre aussi à jour vers new endpoint (actuellement utilise `fetch_boutiques.php`)
3. **Optimisations:**
   - Caching local des boutiques
   - Infinite scroll au lieu de limit=120
   - Filtres côté client après chargement (moins de requêtes)

## Résumé

```
AVANT:
  App → http://192.168.1.36 (hardcoded) → ❌ Couldn't connect

APRÈS:
  App → AsyncStorage config → http://YOUR_IP:YOUR_PORT → ✅ Connected
```

**Temps intégration estimé:** 15-20 minutes  
**Niveau difficulté:** Facile (copy-paste + 2 imports)  
**Bénéfice:** Système config serveur flexible, réutilisable future

---

**Version:** 1.0  
**Date:** 15 avril 2026  
**Status:** ✅ SOLUTION IMPLEMENTATION PRÊTE
