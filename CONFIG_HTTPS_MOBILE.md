# 🔒 Configurer HTTPS sur XAMPP pour Mobile

## Problème
Sur mobile (Android/iOS), les navigateurs **bloquent l'accès à la caméra** si le site n'est pas en HTTPS.

## Solutions

### ✅ Solution 1: Tunnel HTTPS avec ngrok (Le plus rapide - 5 minutes)

1. **Téléchargez ngrok**: https://ngrok.com/download
2. **Décompressez** ngrok.exe dans un dossier
3. **Ouvrez PowerShell** dans ce dossier
4. **Lancez**:
   ```powershell
   .\ngrok http 80
   ```
5. **Copiez l'URL HTTPS** affichée (ex: https://abc123.ngrok.io)
6. **Accédez depuis votre mobile** avec cette URL

**Avantages**: 
- Immédiat, aucune configuration
- Fonctionne sans nom de domaine
- Parfait pour tester

**Inconvénients**: 
- URL temporaire qui change à chaque redémarrage
- Nécessite de laisser ngrok tourner

---

### ✅ Solution 2: Cloudflare Tunnel (Gratuit, permanent)

1. **Créez un compte** sur cloudflare.com
2. **Installez cloudflared**: https://developers.cloudflare.com/cloudflare-one/connections/connect-apps/install-and-setup/installation/
3. **Authentifiez**:
   ```powershell
   cloudflared tunnel login
   ```
4. **Créez un tunnel**:
   ```powershell
   cloudflared tunnel create monsite
   ```
5. **Configurez le tunnel** (créez config.yml):
   ```yaml
   tunnel: <TUNNEL-ID>
   credentials-file: C:\Users\VotreNom\.cloudflared\<TUNNEL-ID>.json

   ingress:
     - hostname: live.votre-domaine.com
       service: http://localhost:80
     - service: http_status:404
   ```
6. **Lancez le tunnel**:
   ```powershell
   cloudflared tunnel run monsite
   ```

**Avantages**: 
- URL permanente avec votre domaine
- Gratuit à vie
- Pas besoin de certificat SSL

---

### ✅ Solution 3: Certificat SSL auto-signé XAMPP (Local seulement)

⚠️ **Attention**: Les certificats auto-signés génèrent des avertissements sur mobile

1. **Ouvrez** Apache config: `C:\xampp\apache\conf\extra\httpd-ssl.conf`
2. **Modifiez les chemins** vers vos certificats
3. **Activez SSL** dans XAMPP Control Panel
4. **Acceptez manuellement** le certificat sur mobile (⚠️ Pas idéal)

---

### ✅ Solution 4: Let's Encrypt avec domaine (Production)

Si vous avez un **nom de domaine** et un **serveur public**:

1. **Installez Certbot**: https://certbot.eff.org/
2. **Obtenez un certificat**:
   ```bash
   certbot --apache -d votre-domaine.com
   ```
3. **Configurez XAMPP** pour utiliser les certificats

---

## 🚀 Recommandation

**Pour tester rapidement**: Utilisez **ngrok** (Solution 1)
**Pour production**: Utilisez **Cloudflare** (Solution 2) ou **Let's Encrypt** (Solution 4)

## 🧪 Tester si HTTPS fonctionne

Ouvrez dans votre mobile:
```
https://votre-url/live/mobile-camera-help.html
```

Cette page vous dira si la configuration est correcte et vous permettra de tester la caméra.

---

## 📱 Permissions Mobile

Après avoir activé HTTPS, pensez à:

1. **Autoriser l'accès caméra** dans les paramètres du navigateur
2. **Recharger la page** (Ctrl+F5 ou F5)
3. **Accepter** la demande de permission quand le navigateur demande

---

## ⚡ Commande rapide ngrok

Pour XAMPP par défaut (port 80):
```powershell
ngrok http 80
```

Pour un port spécifique:
```powershell
ngrok http 8080
```

---

**Besoin d'aide?** Consultez [mobile-camera-help.html](mobile-camera-help.html) depuis votre mobile pour un diagnostic automatique.
