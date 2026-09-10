# 🔧 DÉPANNAGE: Erreur JSON "unexpected character"

## 🐛 Symptôme
```
unexpected character at line 1 column 1 of the JSON data
Le client n'est peut-être pas prêt
💬 Intervention en direct
Connexion au client..
```

## 🔍 Cause
Un fichier PHP renvoie du HTML/texte au lieu de JSON valide. Causes possibles:
1. **Erreur PHP** (syntax error, fatal error)
2. **config.php génère une sortie** (echo, var_dump, warning)
3. **Espace/BOM avant `<?php`**
4. **Table MySQL manquante**

## ✅ Solution Appliquée

### 1. Output Buffering dans tous les fichiers PHP
```php
<?php
header('Content-Type: application/json');
ob_start();  // ← Capturer toute sortie
require_once '../../../config.php';
ob_end_clean();  // ← Jeter la sortie captée
```

Fichiers modifiés:
- ✅ `request_spectator_stream.php`
- ✅ `get_spectator_offer.php`
- ✅ `get_spectator_requests.php`
- ✅ `create_spectator_offer.php`
- ✅ `save_spectator_answer.php`
- ✅ `get_spectator_answer.php`

### 2. Validation JSON côté JavaScript
```javascript
// Vérifier le Content-Type avant de parser
const contentType = response.headers.get('content-type');
if(!contentType || !contentType.includes('application/json')) {
    const textResponse = await response.text();
    console.error('❌ Réponse non-JSON:', textResponse.substring(0, 200));
    throw new Error('Le serveur a renvoyé du HTML au lieu de JSON');
}
```

### 3. Fichier de diagnostic
Créé: `livekite/diagnostic_spectateur.php`
- Teste la connexion à config.php
- Vérifie les tables MySQL
- Renvoie toujours du JSON valide

## 🧪 Comment Tester

### Option 1: Fichier de test complet
Ouvrir dans le navigateur:
```
http://localhost/00/htdocs/EVANTO/KIMRAH/live/test_endpoints_spectateurs.html
```

Ce fichier teste:
- ✅ Diagnostic général
- ✅ Request stream
- ✅ Get offers
- ✅ Get requests

### Option 2: Test manuel d'un endpoint
```javascript
// Console du navigateur
fetch('livekite/diagnostic_spectateur.php')
    .then(r => r.json())
    .then(console.log)
    .catch(console.error);
```

### Option 3: Curl
```bash
curl -X POST http://localhost/00/htdocs/EVANTO/KIMRAH/live/livekite/request_spectator_stream.php \
  -H "Content-Type: application/json" \
  -d '{"session_id":"test","client_id":1,"spectator_id":"test123","spectator_cust_id":1}'
```

## 🔍 Debugging Étapes

### 1. Vérifier le diagnostic
```
http://localhost/.../live/livekite/diagnostic_spectateur.php
```

**Attendu:**
```json
{
  "success": true,
  "message": "Diagnostic OK",
  "database_connected": true,
  "missing_tables": [],
  "php_version": "8.x"
}
```

**Si erreur:**
- Vérifier config.php
- Vérifier connexion MySQL
- Créer les tables manquantes

### 2. Vérifier config.php
```php
// Ajouter au début de config.php si nécessaire
error_reporting(0);  // Masquer warnings
ini_set('display_errors', 0);
```

### 3. Vérifier les tables
```sql
-- Créer manuellement si nécessaire
CREATE TABLE IF NOT EXISTS tbl_spectator_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(100),
    client_id INT,
    spectator_id VARCHAR(100),
    spectator_cust_id INT,
    status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session(session_id),
    INDEX idx_spectator(spectator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_spectator_offers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(100),
    spectator_id VARCHAR(100),
    offer_sdp TEXT,
    offer_type VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session(session_id),
    INDEX idx_spectator(spectator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_spectator_answers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(100),
    spectator_id VARCHAR(100),
    answer_sdp TEXT,
    answer_type VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session(session_id),
    INDEX idx_spectator(spectator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4. Logs Console
Ouvrir la console du navigateur (F12) et chercher:
```
❌ Réponse non-JSON: ...
```

Le début du message d'erreur indique le problème.

## 🎯 Messages Attendus

### Succès
```
Console:
🎬 Connexion spectateur → client intervention
📤 Demande au client de créer une offre pour spectateur...
📥 Réponse demande: {success: true, spectator_id: "..."}
⏳ Polling pour l'offre du client...
```

### En attente (normal)
```
📥 Poll #1: Pas encore d'offre
📥 Poll #2: Pas encore d'offre
...
```

Le client doit être en intervention active pour créer des offres.

## 🚨 Erreurs Courantes

### 1. "Table doesn't exist"
**Solution:** Tables créées automatiquement au premier appel, ou créer manuellement (SQL ci-dessus)

### 2. "config.php not found"
**Solution:** Vérifier le chemin `../../../config.php` depuis `livekite/`

### 3. "$pdo undefined"
**Solution:** config.php doit définir `$pdo` avec PDO

### 4. Timeout (15 secondes)
**Cause:** Le client n'est pas actif ou ne surveille pas les demandes
**Solution:** Le client doit avoir démarré son intervention avec caméra active

## ✅ Résultat Final

Après correction, les spectateurs voient:
1. ✅ "📡 Demande de connexion..." (1s)
2. ✅ "⏳ En attente du client..." (2-5s)
3. ✅ "🔗 Connexion..." (1s)
4. ✅ **VIDÉO DU CLIENT S'AFFICHE** 🎥