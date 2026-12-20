import type { Metadata } from "next";
import { RequirePermission } from "@/features/auth/require-permission";
import { ReceptionForm } from "@/features/orders/reception/reception-form";

export const metadata: Metadata = { title: "Réception" };

export default function ReceptionPage() {
  return (
    <RequirePermission anyOf={["orders.create"]}>
      <ReceptionForm />
    </RequirePermission>
  );
}
