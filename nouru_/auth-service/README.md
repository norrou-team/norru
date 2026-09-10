# NOURU Auth Service (migration optionnelle)

Ce service Node/Express est une base de migration progressive pour remplacer l'auth PHP sans casser l'existant.

Il n'est pas branche par defaut sur l'application mobile. L'API PHP `nouru_/app/api_php/api_mobile_auth.php` reste la source active.

## Demarrage

Depuis le dossier du service:

```bash
cd nouru_/auth-service
npm install
npm start
```

Depuis l'application mobile:

```bash
cd nouru_/app
npm run auth:install
npm run auth:start
```

## Variables

```bash
PORT=4101
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=root
DB_PASSWORD=
DB_NAME=kimrah
NOURU_JWT_SECRET=change-me
REDIS_URL=redis://127.0.0.1:6379
CORS_ORIGIN=http://localhost:8081
```

`REDIS_URL` est optionnel. Sans Redis, la blacklist de tokens utilise `tbl_token_blacklist` dans MySQL.

## Endpoints

- `GET /health`
- `POST /auth/login`
- `POST /auth/refresh`
- `POST /auth/logout`

Le service reutilise les tables legacy:

- `tbl_customer`
- `tbl_user_sessions`
- `tbl_token_blacklist`

## Strategie de migration

1. Garder PHP actif.
2. Lancer ce service sur un port interne.
3. Tester login/refresh/logout avec les memes comptes.
4. Brancher progressivement l'app mobile via `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL`.
5. Retirer les actions PHP seulement quand tous les modules dependent du service Node.

## Branchement mobile

Par defaut, l'app mobile continue d'utiliser `api_php/api_mobile_auth.php`.

Pour activer Node Auth dans `nouru_/app/.env`:

```bash
EXPO_PUBLIC_AUTH_SERVICE_BASE_URL=http://192.168.1.36:4101
```

Ensuite relancer Metro avec cache propre si besoin.
