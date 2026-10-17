import React from "react";

import { useAuth } from "../../auth/AuthContext";
import { requestVendorNavigation, useVendorNotifications } from "../../api/vendorNotifications";
import VendorNotificationsScreen from "./VendorNotificationsScreen";

/** Centre de notifications vendeur autonome (ouvert hors du tableau de bord) : la destination est relayée au tableau de bord. */
export default function VendorNotificationCenter({ onClose, onOpenDashboard }: { onClose: () => void; onOpenDashboard: () => void }) {
  const { user } = useAuth();
  const n = useVendorNotifications(Number(user?.boutique_id) || 0, 15000);
  return (
    <VendorNotificationsScreen
      items={n.items}
      loading={n.loading}
      error={n.error}
      onRefresh={n.refresh}
      onMarkRead={(key) => void n.markRead(key)}
      onMarkAllRead={() => void n.markAllRead()}
      onOpen={(target) => { requestVendorNavigation(target); onClose(); onOpenDashboard(); }}
      onClose={onClose}
    />
  );
}
