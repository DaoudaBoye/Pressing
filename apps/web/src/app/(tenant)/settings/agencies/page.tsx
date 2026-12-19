import type { Metadata } from "next";
import { AgencyList } from "@/features/agencies/agency-list";
import { RequirePermission } from "@/features/auth/require-permission";

export const metadata: Metadata = { title: "Agences" };

export default function AgenciesPage() {
  return (
    <RequirePermission anyOf={["agencies.manage"]}>
      <AgencyList />
    </RequirePermission>
  );
}
