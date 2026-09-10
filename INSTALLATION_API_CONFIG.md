# 📦 Installation & Configuration - Système API Serveur

## Dépendances Requises

Ce système nécessite `@react-native-async-storage/async-storage` pour persister la configuration serveur.

### Vérifier l'Installation

```bash
cd nouru_/app
npm list @react-native-async-storage/async-storage
# OU
yarn list @react-native-async-storage/async-storage
```

### Si Non Installé

```bash
npm install @react-native-async-storage/async-storage
# OU
yarn add @react-native-async-storage/async-storage

# Puis mise à jour des dépendances Expo
npx expo install
```

## Fichiers Créés/Modifiés

### Nouveaux Fichiers

```
src/
├── config/
│   └── server.ts ..................... (NOUVEAU) Config serveur + test connection
├── context/
│   └── ApiContext.ts .................. (NOUVEAU) Context React pour config
└── screens/
    └── ApiConfigScreen.tsx ............ (NOUVEAU) Écran UI pour configurer serveur
```

### Fichiers Modifiés

```
src/
├── config/
│   └── api.ts ......................... (MODIFIÉ) Ajout commentaires server.ts
└── api/
    └── http.ts ........................ (INCHANGÉ mais compatible)
```

## Intégration dans App.tsx

### Avant (Structure Actuelle)

```tsx
// app.tsx ou App.tsx
export default function App() {
  return (
    <AuthContext.Provider value={...}>
      <NavigationContainer>
        {/* ... stacks ... */}
      </NavigationContainer>
    </AuthContext.Provider>
  );
}
```

### Après (Avec ApiProvider)

```tsx
import { ApiProvider } from "./src/context/ApiContext";
import { AuthContext, AuthContextProvider } from "./src/auth/AuthContext";

export default function App() {
  return (
    <ApiProvider>  {/* ← NOUVEAU - Wrap tout */}
      <AuthContext.Provider value={...}>
        <NavigationContainer>
          {/* ... stacks ... */}
        </NavigationContainer>
      </AuthContext.Provider>
    </ApiProvider>
  );
}
```

## Intégration de ApiConfigScreen dans Navigation

### Option 1: Stack Navigator Séparé (Recommandé)

```tsx
// Dans votre file de navigation principale
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { ApiConfigScreen } from "./src/screens/ApiConfigScreen";

const SettingsStack = createNativeStackNavigator();

function SettingsStackNavigator() {
  return (
    <SettingsStack.Navigator>
      <SettingsStack.Screen 
        name="ApiConfig" 
        component={ApiConfigScreen}
        options={{ title: "Configuration API" }}
      />
      {/* ... autres screens settings ... */}
    </SettingsStack.Navigator>
  );
}
```

### Option 2: Tab Drawer avec Accès Direct

```tsx
// Dans votre Drawer Navigator
<Drawer.Screen 
  name="ApiConfig" 
  component={ApiConfigScreen}
  options={{
    drawerLabel: "⚙️ Config API",
    title: "Configuration du Serveur"
  }}
/>
```

### Option 3: Modal au Démarrage (Pour Un Premier Accès)

```tsx
// Dans HomeScreen ou App.tsx
import { useApiConfig } from "./src/context/ApiContext";

function App() {
  const { config } = useApiConfig();
  const [showApiConfig, setShowApiConfig] = useState(false);
  
  // Si config pas encore définie, afficher config screen
  useEffect(() => {
    if (config === null) {
      setShowApiConfig(true);
    }
  }, [config]);
  
  return (
    <>
      {showApiConfig && <ApiConfigScreen />}
      {/* ... reste de l'app ... */}
    </>
  );
}
```

## Configuration Initiale - Workflow Utilisateur

### Première Utilisation

1. **Lancer l'app** → ApiProvider charge la config depuis AsyncStorage (par défaut: 192.168.1.36)
2. **Si IP incorrecte** → Erreur "Network request failed" au chargement Magasin
3. **Aller à ApiConfig screen** (Settings ou Drawer)
4. **Entrer votre IP serveur**
   - Depuis Windows (serveur): `ipconfig` → IPv4 Address
   - Ex: `192.168.1.50` ou `10.34.61.171`
5. **Cliquer "Tester la connexion"**
   - ✓ Si succès: Configuration bon, sauvegarder
   - ✗ Si erreur: Vérifier IP, pare-feu, XAMPP statut
6. **Redémarrer l'app** → Magasin affichera boutiques

### Accès Ultérieurs

- Configuration persiste dans AsyncStorage
- Changer manuellement via ApiConfigScreen (Settings)
- Ou définir via env var: `EXPO_PUBLIC_API_BASE_URL=http://192.168.1.50/...`

## Exemple: Intégration Complète

### App.tsx

```tsx
import React from "react";
import { ApiProvider } from "./src/context/ApiContext";
import { AuthContextProvider } from "./src/auth/AuthContext";
import { NavigationContainer } from "@react-navigation/native";
import { createNativeStackNavigator } from "@react-navigation/native-stack";
import HomeScreen from "./src/screens/HomeScreen";
import { ApiConfigScreen } from "./src/screens/ApiConfigScreen";

const Stack = createNativeStackNavigator();

export default function App() {
  return (
    <ApiProvider>
      <AuthContextProvider>
        <NavigationContainer>
          <Stack.Navigator>
            <Stack.Screen name="Home" component={HomeScreen} />
            <Stack.Screen 
              name="ApiConfig" 
              component={ApiConfigScreen}
              options={{ title: "Config Serveur API" }}
            />
          </Stack.Navigator>
        </NavigationContainer>
      </AuthContextProvider>
    </ApiProvider>
  );
}
```

### HomeScreen.tsx - Ajouter Bouton Config

```tsx
import { useNavigation } from "@react-navigation/native";

export default function HomeScreen() {
  const navigation = useNavigation();
  
  // ... existing code ...
  
  return (
    <SafeAreaView>
      <View style={{paddingHorizontal: 12, paddingVertical: 8}}>
        <Pressable 
          style={{paddingVertical: 8}}
          onPress={() => navigation.navigate("ApiConfig")}
        >
          <Text style={{color: "#2196F3", fontSize: 14}}>
            ⚙️ Config API (test réseau)
          </Text>
        </Pressable>
      </View>
      {/* ... rest of HomeScreen ... */}
    </SafeAreaView>
  );
}
```

## Résumé du Flux Technique

```mermaid
graph TB
    A["App.tsx"] -->|wrap| B["ApiProvider"]
    B -->|load async| C["AsyncStorage<br/>config serveur"]
    C -->|provide| D["useApiConfig()"]
    D -->|available in| E["HomeScreen<br/>ApiConfigScreen"]
    E -->|build URL| F["buildServerUrl"]
    F -->|construire| G["http://IP:PORT/PATH/..."]
    G -->|fetch| H["XAMPP Apache"]
    H -->|execute| I["api_boutiques_mobile.php"]
    I -->|return| J["JSON boutiques"]
```

## Vérification Post-Intégration

### Checklist

- [ ] `@react-native-async-storage/async-storage` installé
- [ ] `ApiProvider` enveloppé dans App.tsx
- [ ] `ApiConfigScreen` intégré dans navigation
- [ ] App lance sans erreur
- [ ] ApiConfigScreen accessible (Settings/Drawer)
- [ ] Test connexion réussit avec IP correcte
- [ ] Magasin affiche boutiques après config
- [ ] Redémarrage app → boutiques réapparaissent (config persistée)

## Troubleshooting

### "ApiContext must be used within ApiProvider"
→ Vérifiez que ApiProvider enveloppe la navigation/stacks

### "AsyncStorage import failed"
→ Installez la dépendance: `npm install @react-native-async-storage/async-storage`

### Config toujours "192.168.1.36"
→ AsyncStorage charge avec delay async - attendez le premier rendu
→ Ou rechargez l'app

### Still "Network request failed"
→ Fichier [DIAGNOSTIC_NETWORK_MAGASIN.md](./DIAGNOSTIC_NETWORK_MAGASIN.md)

---

**Version:** 1.0  
**Date:** 15 avril 2026  
**Statut:** ✅ Prêt à intégrer
