import type { Metadata } from "next";
import { RoleList } from "@/features/roles/role-list";
import { RequirePermission } from "@/features/settings/settings-nav";

export const metadata: Metadata = { title: "Rôles" };

export default function RolesPage() {
  return (
    <RequirePermission anyOf={["roles.manage"]}>
      <RoleList />
    </RequirePermission>
  );
}
