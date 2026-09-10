import type { EndpointGroup } from "./types";

export const dashboardEndpoints: EndpointGroup = {
  headerMetrics: {
    name: "headerMetrics",
    path: "/nouru_/app/api_php/ajax_dashboard_header_metrics.php",
    method: "GET",
    requiresSession: true,
    description: "KPI de tete dashboard fournisseur",
  },
  insights: {
    name: "insights",
    path: "/nouru_/app/api_php/ajax_dashboard_insights.php",
    method: "GET",
    requiresSession: true,
    description: "Insights dashboard fournisseur",
  },
  liveMetrics: {
    name: "liveMetrics",
    path: "/nouru_/app/api_php/ajax_dashboard_live_metrics.php",
    method: "GET",
    requiresSession: true,
    description: "Metriques live en temps reel",
  },
  vendorReports: {
    name: "vendorReports",
    path: "/nouru_/app/api_php/api_vendor_reports.php",
    method: "GET",
    requiresSession: true,
    description: "Rapports fournisseur, exports CSV/PDF et analytics conversion",
  },
  vendorAutoReply: {
    name: "vendorAutoReply",
    path: "/nouru_/app/api_php/api_vendor_auto_reply.php",
    method: "POST",
    requiresSession: true,
    description: "Message automatique fournisseur pour premier contact client",
  },
};
