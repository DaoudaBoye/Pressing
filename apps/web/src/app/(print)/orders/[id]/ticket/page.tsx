import type { Metadata } from "next";
import { RequirePermission } from "@/features/auth/require-permission";
import { OrderTicketRoute } from "@/features/orders/routes";

export const metadata: Metadata = { title: "Ticket de dépôt" };

export default function OrderTicketPage() {
  return (
    <RequirePermission anyOf={["orders.view", "orders.create"]}>
      <OrderTicketRoute />
    </RequirePermission>
  );
}
