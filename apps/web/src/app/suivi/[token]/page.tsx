import type { Metadata } from "next";
import { TrackingRoute } from "@/features/orders/routes";

export const metadata: Metadata = { title: "Suivi de commande", robots: { index: false, follow: false } };

export default function TrackingPage() {
  return <TrackingRoute />;
}
