import type { Metadata } from "next";
import { RequirePermission } from "@/features/auth/require-permission";
import { OrderList } from "@/features/orders/order-list";

export const metadata: Metadata = { title: "Commandes" };

export default function OrdersPage() {
  return (
    <RequirePermission anyOf={["orders.view", "orders.create"]}>
      <OrderList />
    </RequirePermission>
  );
}
