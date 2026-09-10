import type { EndpointGroup } from "./types";

export const commerceEndpoints: EndpointGroup = {
  affiliateWallet: {
    name: "affiliateWallet",
    path: "/nouru_/app/api_php/api_affiliate_wallet.php",
    method: "POST",
    requiresSession: true,
    description: "Affiliation, ambassadeurs, commissions, wallet et retraits",
  },
  returnsRefunds: {
    name: "returnsRefunds",
    path: "/nouru_/app/api_php/api_returns_refunds.php",
    method: "POST",
    requiresSession: true,
    description: "Retours, remboursements, restauration stock/coupons/commissions",
  },
  paymentGateway: {
    name: "paymentGateway",
    path: "/nouru_/app/api_php/api_payment_gateway.php",
    method: "POST",
    requiresSession: true,
    description: "Intentions de paiement MaxiCash et Flutterwave",
  },
  storePickup: {
    name: "storePickup",
    path: "/nouru_/app/api_php/api_store_pickup.php",
    method: "POST",
    requiresSession: true,
    description: "Retrait en boutique, QR Code, code numerique et validation vendeur",
  },
};


