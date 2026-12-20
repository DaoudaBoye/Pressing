import { Badge } from "@/components/ui/badge";
import type { OrderStatus } from "./api";

const TONES: Record<OrderStatus, "neutral" | "accent" | "success" | "warning" | "danger"> = {
  received: "accent",
  in_progress: "warning",
  ready: "success",
  delivered: "neutral",
  cancelled: "danger",
};

export const STATUS_LABELS: Record<OrderStatus, string> = {
  received: "Reçue",
  in_progress: "En traitement",
  ready: "Prête",
  delivered: "Retirée",
  cancelled: "Annulée",
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  return <Badge tone={TONES[status]}>{STATUS_LABELS[status]}</Badge>;
}
