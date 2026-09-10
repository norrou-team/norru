"# 📖 LISEZ-MOI D'ABORD - Résolution Magasin "Network Request Failed"

## 🎯 Votre Problème

> "Je suis sur la page magasin ça me renvoie network request failed  
> vérifier l'url api /réseau  
> sur la carte ça ne montre rien  
> et les boutiques ne s'affichent pas"

## ✅ Solution Fournie

J'ai créé un **système de configuration d'IP serveur** pour résoudre ce problème.

### Fichiers Créés

```
src/config/server.ts ........................ Configuration + test connexion
src/context/ApiContext.tsx ................. Provider React pour config globale
src/screens/ApiConfigScreen.tsx ............ Écran UI pour configurer IP
api/.htaccess .............................. Permissions Apache
```

### Fichiers Documentation

```
GUIDE_ACTION_MAGASIN.md ..................... ⭐ COMMENCEZ ICI (15 min)
DIAGNOSTIC_NETWORK_MAGASIN.md ............. Diagnostique détaillé
INSTALLATION_API_CONFIG.md ................. Installation step-by-step
REFERENCE_MAGASINS_VIEWS.md ............... Décomposition fichier PHP existant
RESTRUCTURATION_API_ENDPOINTS.md .......... Historique des changements
```

## 🚀 Démarrage Rapide (15-20 min)

### Étape 1: Préparation (5 min)

```bash
cd nouru_/app
npm install @react-native-async-storage/async-storage
npx expo install
```

### Étape 2: Intégration dans App.tsx (2 min)

```tsx
import { ApiProvider } from "./src/context/ApiContext";

export default function App() {
  return (
    <ApiProvider>  {/* ← AJOUTER CETTE LIGNE */}
      {/* Existing code */}
    </ApiProvider>
  );
}
```

### Étape 3: Ajouter écran config (3 min)

Ajouter dans votre navigation (Drawer ou Settings):
```tsx
import { ApiConfigScreen } from "./src/screens/ApiConfigScreen";

<Drawer.Screen 
  name="ApiConfig" 
  component={ApiConfigScreen}
  options={{ drawerLabel: "⚙️ Config Serveur API" }}
/>
```

### Étape 4: Tester (5 min)

1. Lancer l'app
2. Aller à **⚙️ Config Serveur API** dans le Drawer
3. Entrer votre IP serveur (voir GUIDE_ACTION_MAGASIN.md étape 5)
4. Cliquer **"Tester la connexion"**
5. ✓ Succès → Cliquer **"Enregistrer"** → Retour Magasin

## 📚 Fichiers à Lire

### Option A: Je veux juste ça fait (Rapide ⚡)
→ Lisez: **GUIDE_ACTION_MAGASIN.md** (sections 1-3)

### Option B: Je veux comprendre le diagnostic (Intermédiaire 📖)
→ Lisez dans cet ordre:
1. **GUIDE_ACTION_MAGASIN.md** (vue d'ensemble)
2. **DIAGNOSTIC_NETWORK_MAGASIN.md** (pourquoi ça échoue)
3. **INSTALLATION_API_CONFIG.md** (comment intégrer)

### Option C: Je veux tout comprendre (Approfondi 🔬)
→ Lisez dans cet ordre:
1. **GUIDE_ACTION_MAGASIN.md**
2. **DIAGNOSTIC_NETWORK_MAGASIN.md**
3. **INSTALLATION_API_CONFIG.md**
4. **REFERENCE_MAGASINS_VIEWS.md** (comment fonctionne le PHP)
5. **RESTRUCTURATION_API_ENDPOINTS.md** (architecture globale)

## 🎬 Vidéo Résumée (Texte)

```
┌─────────────────────────────────────────────┐
│ Ce qui se passe maintenant (❌ BROKEN):    │
├─────────────────────────────────────────────┤
│                                             │
│  App Mobile                                 │
│     ↓                                       │
│  Essayer: http://192.168.1.36/...          │
│           ↑ IP HARDCODÉE (mauvaise)        │
│     ↓                                       │
│  ❌ Connection refused / Timeout            │
│     ↓                                       │
│  "Network request failed"                   │
│  Magasin: pas de boutiques, pas de carte   │
│                                             │
└─────────────────────────────────────────────┘

         ↓↓↓ MIGRATION ↓↓↓

┌─────────────────────────────────────────────┐
│ Ce qui va se passer (✅ FIXED):            │
├─────────────────────────────────────────────┤
│                                             │
│  App Mobile                                 │
│     ↓                                       │
│  User: "Config Serveur API"                 │
│     ↓                                       │
│  ApiConfigScreen: "Entrez IP..."            │
│  User: "192.168.1.50"                       │
│  User: "Tester..."                          │
│     ↓                                       │
│  ✓ "Serveur accessible"                     │
│  User: "Enregistrer"                        │
│     ↓                                       │
│  AsyncStorage: Save {ip: 192.168.1.50}      │
│     ↓                                       │
│  Magasin tab                                │
│     ↓                                       │
│  ApiContext: Load config from Storage       │
│  Build URL: http://192.168.1.50/...         │
│     ↓                                       │
│  ✅ API répond                              │
│     ↓                                       │
│  Boutiques chargées + Carte affichée        │
│                                             │
└─────────────────────────────────────────────┘
```

## ⚙️ Configuration IP - Où la Trouver

### Sur votre PC serveur (Windows)

```powershell
# Ouvrir PowerShell et taper:
ipconfig

# Cherchez:
# IPv4 Address. . . . . . . . . . . : 192.168.1.53
#                                      ↑↑↑↑↑↑↑↑↑↑↑↑↑
#                                      Copier cette IP
```

### Vérification: C'est la bonne IP?

Depuis votre **téléphone/émulateur:**

1. Ouvrir navigateur
2. Aller à: `http://192.168.1.53/00/htdocs/EVANTO/KIMRAH/`
3. Vous devriez voir une page HTML
4. Si oui → C'est la bonne IP

## 🔍 Débugging - Si Ça Ne Marche Pas

### "Connection refused"

→ XAMPP Apache pas actif  
→ Solution: Ouvrir XAMPP Control Panel, cliquer "Start" sur Apache

### "Timeout" ou "Cannot reach server"

→ IP incorrecte OU Téléphone pas sur même réseau  
→ Solution: Vérifier IP via `ipconfig`, vérifier WiFi

### "401" ou "403" erreur

→ Permission Apache  
→ Solution: Ne devrait pas arriver, mais vérifiez `.htaccess` dans `api/`

### Config disparaît au redémarrage

→ AsyncStorage bug OU app restarts avant save  
→ Solution: Attendez 2-3 secondes avant la sauvegarde, ou refaire config

## 📋 Checklist Finale

```
PRE-INTEGRATION:
  ☐ Node v16+ installé
  ☐ npm/yarn fonctionne
  ☐ AsyncStorage package est disponible

INTEGRATION:
  ☐ ApiProvider ajouté dans App.tsx
  ☐ ApiConfigScreen intégré dans navigation
  ☐ Aucune erreur TypeScript (0 errors)
  ☐ App lance sans crash

FIRST RUN:
  ☐ App sur le même WiFi que serveur
  ☐ XAMPP Apache actif
  ☐ ApiConfigScreen accessible
  ☐ Test connexion: ✓ Succès
  ☐ Config enregistrée
  ☐ Magasin tab affiche boutiques

POST-CONFIG:
  ☐ Redémarrer app → Boutiques persistent
  ☐ Filtres (recherche/type/pays/ville) fonctionnent
  ☐ Carte affiche utilisateur + boutiques
```

## 🆘 Support Rapide

**Q: Après intégration, j'ai erreur TypeScript**  
A: Vérifiez les imports, vérifiez chemin `src/context/ApiContext.ts`

**Q: ApiConfigScreen n'apparaît pas**  
A: Vérifiez que c'est dans la navigation (Drawer ou Stack)

**Q: Test connexion toujours "erreur réseau"**  
A: Vérifiez XAMPP Apache, vérifiez IP correcte, vérifiez pare-feu

**Q: Boutiques vides même avec config OK**  
A: Vérifiez que tbl_boutiques a de données dans phpMyAdmin

## 🎁 Bonus

Ce système de configuration :
- ✅ Réutilisable pour d'autres endpoints
- ✅ Facile à debugger (UI dédié pour test)
- ✅ Persiste automatiquement
- ✅ Supportera futur multi-serveurs

## 📞 Pour Continuer

Après que Magasin fonctionne:

1. **Autre features:** Fournisseurs, Dashboard, etc.
2. **Optimisations:** Caching, infinite scroll
3. **Admin web:** Mettre à jour `Magasins.views.php` pour pointer vers nouveau endpoint

---

**Commencez par:** [GUIDE_ACTION_MAGASIN.md](./GUIDE_ACTION_MAGASIN.md) 👈

**Temps estimé:** 15-20 minutes pour fix complet  
**Niveau:** Intermédiaire (copier quelques lignes de code)  
**Résultat:** Page Magasin fonctionne, boutiques affichées ✅

---

Version: 1.0 | Date: 15 avril 2026 | Status: ✅ PRÊT
