import type { Metadata } from "next";
import { RoleList } from "@/features/roles/role-list";
import { RequirePermission } from "@/features/auth/require-permission";

export const metadata: Metadata = { title: "Rôles" };

export default function RolesPage() {
  return (
    <RequirePermission anyOf={["roles.manage"]}>
      <RoleList />
    </RequirePermission>
  );
}
