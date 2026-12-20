import type { ReactNode } from "react";
import { TenantShell } from "@/components/layout/tenant-shell";
import { AuthGate } from "@/features/auth/auth-gate";

export default function TenantLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <AuthGate>
      <TenantShell>{children}</TenantShell>
    </AuthGate>
  );
}
