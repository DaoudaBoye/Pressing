import type { ReactNode } from "react";
import { PlatformGate } from "@/features/platform/platform-gate";
import { PlatformShell } from "@/features/platform/platform-shell";

export default function ConsoleLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <PlatformGate>
      <PlatformShell>{children}</PlatformShell>
    </PlatformGate>
  );
}
