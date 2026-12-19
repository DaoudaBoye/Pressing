import type { ReactNode } from "react";
import { AuthGate } from "@/features/auth/auth-gate";

/** Pages d'impression : session requise, sans la navigation de l'application. */
export default function PrintLayout({ children }: Readonly<{ children: ReactNode }>) {
  return <AuthGate>{children}</AuthGate>;
}
