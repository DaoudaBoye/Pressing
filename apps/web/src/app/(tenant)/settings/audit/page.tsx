import type { Metadata } from "next";
import { AuditLog } from "@/features/audit/audit-log";
import { RequirePermission } from "@/features/auth/require-permission";

export const metadata: Metadata = { title: "Journal d'audit" };

export default function AuditPage() {
  return (
    <RequirePermission anyOf={["audit.view"]}>
      <AuditLog />
    </RequirePermission>
  );
}
