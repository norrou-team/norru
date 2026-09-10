# 🚀 QUICK START - Magasin Fix en 20 Minutes

## ⚡ TL;DR

**Problème:** Magasin → Network Request Failed  
**Cause:** IP serveur incorrecte  
**Solution:** Config serveur dynamique  
**Temps:** 15-20 min  
**Dépendances:** 1 (`@react-native-async-storage/async-storage`)

---

## Step 1️⃣: Install (2 min)

```bash
cd nouru_/app
npm install @react-native-async-storage/async-storage
npx expo install
```

---

## Step 2️⃣: Copy 3 Files (5 min)

Créer ces fichiers avec le contenu de ce dossier:

```
src/config/server.ts              (80 lines)
src/context/ApiContext.ts         (40 lines)
src/screens/ApiConfigScreen.tsx   (120 lines)
```

Copier-coller contenu exact depuis les fichiers créés.

---

## Step 3️⃣: Modify App.tsx (2 min)

```tsx
// Haut du fichier - ajouter import
import { ApiProvider } from "./src/context/ApiContext";

// Dans le composant App - wrap navigation
export default function App() {
  return (
    <ApiProvider>  {/* ← AJOUTER CETTE LIGNE */}
      {/* Existing: AuthContext, NavigationContainer, etc. */}
    </ApiProvider>
  );
}
```

---

## Step 4️⃣: Add Navigation (3 min)

Dans Drawer Navigator ou Stack Navigator:

```tsx
import { ApiConfigScreen } from "./src/screens/ApiConfigScreen";

{/* Ajouter cette ligne */}
<Drawer.Screen 
  name="ApiConfig" 
  component={ApiConfigScreen}
  options={{ drawerLabel: "⚙️ Config Serveur API" }}
/>
```

---

## Step 5️⃣: Test (8 min)

### Première utilisation:

1. Lancer l'app: `npx expo start`
2. Ouvrir drawer → **⚙️ Config Serveur API**
3. Trouver votre IP (voir section "Trouver IP")
4. Entrer IP → Test → ✓ Succès
5. Enregistrer
6. Aller à Magasin → Voir boutiques ✓

---

## 🔍 Trouver Votre IP

### Sur PC Serveur (Windows)

```powershell
ipconfig
# ↓ Cherchez:
# IPv4 Address. . . . . . . . . . . : 192.168.1.50
#                                     ↑ Copier cette IP
```

### Vérifier

Navigateur sur PC: `http://192.168.1.50/00/htdocs/EVANTO/KIMRAH/`  
Devrait afficher une page HTML.

---

## ✅ Checklist

```
☐ AsyncStorage installé
☐ 3 fichiers TS créés
☐ App.tsx modifié (ApiProvider ajouté)
☐ Navigation modifiée (ApiConfigScreen ajouté)
☐ App démarre sans crash
☐ ⚙️ Config visible en Drawer
☐ Test connexion: ✓ Succès (avec correcte IP)
☐ Config enregistrée
☐ Magasin affiche boutiques
```

---

## 🐛 Issues Rapides

| Symptôme | Fix |
|----------|-----|
| AsyncStorage not found | `npm install @react-native-async-storage/async-storage` |
| ApiConfigScreen n'apparaît pas | Vérifier navigation (Drawer/Stack) |
| Test connexion échoue | Vérifier IP: `ipconfig` sur PC |
| XAMPP pas accessible | XAMPP Apache doit être **vert** |
| Boutiques vides | Vérifier tbl_boutiques en BD (phpMyAdmin) |

---

## 📚 Besoin de Détails?

- **Installation complet:** [INSTALLATION_API_CONFIG.md](./INSTALLATION_API_CONFIG.md)
- **Diagnostic:** [DIAGNOSTIC_NETWORK_MAGASIN.md](./DIAGNOSTIC_NETWORK_MAGASIN.md)
- **Actions détaillé:** [GUIDE_ACTION_MAGASIN.md](./GUIDE_ACTION_MAGASIN.md)
- **Tous les docs:** [INDEX_DOCUMENTATION.md](./INDEX_DOCUMENTATION.md)

---

## 🎯 Final Workflow

```
npm install ...
   ↓
Copier 3 fichiers TS
   ↓
Modifier App.tsx
   ↓
Ajouter à Navigation
   ↓
npx expo start
   ↓
Drawer → ⚙️ Config
   ↓
Entrer IP → Test → Enregistrer
   ↓
Magasin → Boutiques affichées ✓
```

---

**Version:** 1.0  
**Date:** 15 avril 2026  
**Status:** ✅ READY
