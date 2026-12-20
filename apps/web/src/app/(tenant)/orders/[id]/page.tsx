import type { Metadata } from "next";
import { RequirePermission } from "@/features/auth/require-permission";
import { OrderDetailRoute } from "@/features/orders/routes";

export const metadata: Metadata = { title: "Commande" };

export default function OrderPage() {
  return (
    <RequirePermission anyOf={["orders.view", "orders.create"]}>
      <OrderDetailRoute />
    </RequirePermission>
  );
}
