# 🔧 Diagnostic - Erreur "Network Request Failed" (Magasin)

## Problème

L'app affiche "network request failed" lors du chargement des boutiques sur la page Magasin. Les boutiques et la carte ne s'affichent pas.

## Cause Probable

L'adresse IP du serveur XAMPP configurée dans l'app ne correspond pas à l'IP réelle de la machine où XAMPP s'exécute.

**Configuration actuelle (en dur) :**
```javascript
// src/config/api.ts - Adresses IP par défaut
const knownLanBaseUrls = [
  `http://192.168.1.36/00/htdocs/EVANTO/KIMRAH`,     // ← Votre IP?
  `http://10.34.61.171/00/htdocs/EVANTO/KIMRAH`,     // ← Ou celle-ci?
];
```

## Solution - 3 Options

### Option 1️⃣ : Configuration Dynamique (RECOMMANDÉE)

L'app dispose maintenant d'un écran de configuration pour définir l'adresse IP.

#### Étapes :

1. **Importez le `ApiProvider` dans votre App.tsx :**
```tsx
import { ApiProvider } from "./src/context/ApiContext";

export default function App() {
  return (
    <ApiProvider>
      <YourNavigationComponent />
    </ApiProvider>
  );
}
```

2. **Intégrez `ApiConfigScreen` dans votre navigateur :**
   - Ajoutez une route vers `ApiConfigScreen` (ex: Settings)
   - Ou montrez-la au premier démarrage si pas de config sauvegardée

```tsx
import { ApiConfigScreen } from "./src/screens/ApiConfigScreen";

// Dans votre navigation
<Stack.Screen name="ApiConfig" component={ApiConfigScreen} />
```

3. **Trouvez votre adresse IP :**

   **Sur Windows (serveur XAMPP) :**
   ```powershell
   ipconfig
   ```
   Cherchez "Adresse IPv4" sous l'adapter réseau (ex: 192.168.1.x)

   **Depuis l'app, testez :**
   - Allez à l'écran ApiConfig
   - Entrez votre IP
   - Cliquez "Tester la connexion"
   - Si ✓ Succès → sauvegardez et redémarrez

### Option 2️⃣ : Variable d'Environnement

```powershell
# Windows PowerShell - Avant de lancer l'app:
$env:EXPO_PUBLIC_API_BASE_URL='http://192.168.1.36/00/htdocs/EVANTO/KIMRAH'
npx expo start
```

Remplacez `192.168.1.36` par votre IP réelle.

### Option 3️⃣ : Modifier Directement le Code

```typescript
// src/config/api.ts - Ligne 13
const knownLanBaseUrls = [
  `http://VOTRE_IP_ICI/00/htdocs/EVANTO/KIMRAH`,  // ← Changez ceci
  `http://192.168.1.36/00/htdocs/EVANTO/KIMRAH`,
];
```

## Points de Vérification

### ✅ Checklist Diagnostic

- [ ] **XAMPP est actif ?** Apache doit être "en vert" dans XAMPP Control Panel
- [ ] **PHP fonctionne ?** Visitez http://localhost/phpmyadmin - si ça charge, PHP OK
- [ ] **Endpoint accessible ?** Visitez http://VOTRE_IP/00/htdocs/EVANTO/KIMRAH/api/endpoints/php/api_boutiques_mobile.php
  - Vous devrais voir du JSON avec `"success": true`
- [ ] **Pare-feu bloque les ports ?** Vérifiez que le port 80 (ou le votre) n'est pas bloqué
- [ ] **App et Serveur sur le même réseau ?** Téléphone et PC doivent être sur même WiFi

## Architecture - Flux de Requête

```
HomeScreen.tsx (Magasin)
  ↓
apiGetJson("/api/endpoints/php/api_boutiques_mobile.php?...")
  ↓
src/api/http.ts (apiUrls)
  ↓
src/config/api.ts (getApiBaseCandidates)
  ↓
AsyncStorage (config serveur) OR env var OR IP auto-détection
  ↓
http://192.168.1.36/00/htdocs/EVANTO/KIMRAH/api/endpoints/php/api_boutiques_mobile.php
  ↓
Serveur XAMPP - Apache
  ↓
C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\api\endpoints\php\api_boutiques_mobile.php (PHP)
  ↓
MySQL Database
  ↓
JSON Response {success: true, filters: {...}, boutiques: [...]}
  ↓
HomeScreen.tsx reçoit et affiche boutiques
```

## Fichiers Importants

| Fichier | Rôle |
|---------|------|
| `src/config/api.ts` | Candidates d'URL (IP, ports, chemins) |
| `src/config/server.ts` | Config serveur avec AsyncStorage |
| `src/context/ApiContext.ts` | Context React pour config globale |
| `src/screens/ApiConfigScreen.tsx` | 🆕 Écran UI pour configurer l'IP |
| `src/api/http.ts` | Fetch wrapper (essaie multiples URLs) |
| `api/endpoints/php/api_boutiques_mobile.php` | Endpoint PHP backend |

## Logs & Debugging

### Activer le Debug dans ApiConfigScreen

```tsx
const handleTest = async () => {
  const testConfig: ApiServerConfig = {
    hostname,
    port: parseInt(port, 10) || 80,
    protocol,
    basePath,
  };
  
  // DEBUG: Log l'URL testée
  const testUrl = buildServerUrl(testConfig, '/api/endpoints/php/api_boutiques_mobile.php?limit=1');
  console.log("🔍 Testing URL:", testUrl);
  
  setTesting(true);
  const result = await testServerConnection(testConfig);
  console.log("📦 Test result:", result);
  setTestResult(result);
  setTesting(false);
};
```

### Logs dans HomeScreen - Magasin Tab

Ajoutez dans le useEffect qui charge les boutiques (ligne ~600):

```typescript
useEffect(() => {
  // ...existing code...
  const endpointPath = endpoints.stores.listStores.path;
  console.log("🛍️ Magasin - Loading boutiques");
  console.log("   Endpoint path:", endpointPath);
  console.log("   API Base:", apiConfig?.config ? buildServerUrl(apiConfig.config, "") : "NOT_LOADED");
  
  // Reste du useEffect...
}, [activeSection, magasinSearch, magasinCity, selectedTypeId, selectedCountryId]);
```

## Mises à Jour Faites

✅ Créé `src/config/server.ts` - Interface de config serveur  
✅ Créé `src/screens/ApiConfigScreen.tsx` - Écran UI de configuration  
✅ Créé `src/context/ApiContext.ts` - Context React pour config globale  
✅ Modifié `src/config/api.ts` - Commentaires améliorés  

## Prochaines Étapes

1. **Intégrez ApiProvider** dans App.tsx
2. **Ajoutez ApiConfigScreen** à votre navigation
3. **Lancez l'app** et configurez l'IP
4. **Testez la connexion** depuis l'écran ApiConfig
5. **Vérifiez les boutiques** affichées dans Magasin tab

## Support

Si le problème persiste après ces étapes :

1. Vérifiez que XAMPP Apache est réellement actif
2. Testez `http://192.168.1.36/00/htdocs/EVANTO/KIMRAH/` depuis votre PC - vous devrais voir une page
3. Vérifiez les logs XAMPP pour erreurs PHP
4. Assurez-vous que le téléphone/émulateur peut atteindre le PC (même WiFi, ping test, etc.)

---

**Version:** 1.0 (15 avril 2026)  
**Statut:** ✅ Prêt pour test
