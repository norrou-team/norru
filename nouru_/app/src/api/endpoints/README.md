# Endpoints Registry

Ce dossier centralise tous les endpoints backend utilises par l'app mobile.

## Structure

- `types.ts`: types partages (spec endpoint, registre global)
- `authEndpoints.ts`: endpoints login/logout
- `profileEndpoints.ts`: endpoints profil
- `dashboardEndpoints.ts`: endpoints dashboard fournisseur
- `productsEndpoints.ts`: endpoints produits
- `storesEndpoints.ts`: endpoints magasins/boutiques
- `liveEndpoints.ts`: endpoints live
- `marketingEndpoints.ts`: endpoints marketing
- `index.ts`: registre global exporte

## Objectif

Avancer etape par etape:

1. Ajouter/valider les endpoints d'un module
2. Brancher les ecrans React Native sur ce registre
3. Remplacer les chemins hardcodes par `endpoints.<module>.<endpoint>.path`
4. Ajouter les types de payload/reponse module par module
