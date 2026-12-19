import type { Metadata } from "next";
import { CustomerList } from "@/features/customers/customer-list";
import { RequirePermission } from "@/features/auth/require-permission";

export const metadata: Metadata = { title: "Clients" };

export default function CustomersPage() {
  return (
    <RequirePermission anyOf={["customers.view", "customers.manage"]}>
      <CustomerList />
    </RequirePermission>
  );
}
