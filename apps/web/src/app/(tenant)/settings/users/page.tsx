import type { Metadata } from "next";
import { RequirePermission } from "@/features/auth/require-permission";
import { UserList } from "@/features/users/user-list";

export const metadata: Metadata = { title: "Employés" };

export default function UsersPage() {
  return (
    <RequirePermission anyOf={["users.view", "users.manage"]}>
      <UserList />
    </RequirePermission>
  );
}
