# NOURU - Retrait en boutique

## Objectif
Permettre a un client physiquement present chez un vendeur de commander via NOURU sans frais de livraison, tout en gardant paiement securise, facture, historique, coupons, points fidelite et statistiques.

## Flux client
1. Panier > choix du mode de reception.
2. Modes disponibles: `HOME_DELIVERY`, `EXPRESS_DELIVERY`, `STORE_PICKUP`.
3. En `STORE_PICKUP`, le devis force `shipping_amount = 0` et affiche `Disponible immediatement`.
4. Apres paiement confirme, le client recupere un QR Code et un code numerique a 6 chiffres.
5. Le QR/code est valable une seule fois et expire selon `NOURU_PICKUP_TTL_SECONDS` ou 48h par defaut.

## Flux vendeur
1. Appeler `api_store_pickup.php?action=vendor_pickups` pour afficher les retraits de sa boutique.
2. Scanner le QR puis appeler `validate_qr` avec `qr_payload`, ou appeler `validate_code` avec `payment_id`, `boutique_id`, `code`.
3. Le backend verifie boutique, vendeur, expiration, statut paiement et tentative abusive.
4. Validation: statut `confirmed`, facture assuree, commissions reglees, realtime `pickup:confirmed`.

## Tables
Migration: `api_php/migrations/2026_07_07_store_pickup.sql`.

Tables principales:
- `nouru_store_pickups`: ticket QR/code par commande et boutique.
- `nouru_store_pickup_events`: audit des creations, tentatives, validations.

Champs ajoutes:
- `tbl_payment.delivery_type`, `pickup_status`, `pickup_*`.
- `tbl_payment_boutique.delivery_type`, `pickup_status`, `pickup_*`.

## Endpoints
- `api_mobile_orders.php?action=cart_quote&delivery_type=STORE_PICKUP`
- `api_mobile_orders.php action=create_order delivery_type=STORE_PICKUP`
- `api_store_pickup.php?action=my_pickups`
- `api_store_pickup.php?action=vendor_pickups`
- `api_store_pickup.php?action=mark_arrived`
- `api_store_pickup.php?action=validate_qr`
- `api_store_pickup.php?action=validate_code`

## Securite
- Token QR et code numerique stockes en hash HMAC.
- Valeurs affichables stockees chiffrees AES-256-CBC.
- Validation refusee si paiement non confirme, ticket expire, mauvais vendeur, mauvaise boutique, code deja consomme ou trop de tentatives.

## Tests
- `npm run db:store-pickup`
- `php -l api_php/api_mobile_orders.php`
- `php scripts/checkout_flow_probe.php seed`
- `php scripts/checkout_flow_probe.php pickup_quote`
- `php scripts/checkout_flow_probe.php pickup_order`
- `npm run test:e2e-commerce`