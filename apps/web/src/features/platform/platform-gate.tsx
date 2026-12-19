"use client";

import { useRouter } from "next/navigation";
import { createContext, useContext, useEffect, type ReactNode } from "react";
import { FullScreenLoader } from "@/components/layout/full-screen-state";
import { ErrorState } from "@/components/ui/states";
import { ApiError } from "@/lib/api/client";
import { usePlatformMe, type PlatformUser } from "./api";

const PlatformSessionContext = createContext<PlatformUser | null>(null);

/** Console SaaS : réservée aux comptes de l'éditeur (garde « platform » côté API). */
export function PlatformGate({ children }: { children: ReactNode }) {
  const router = useRouter();
  const me = usePlatformMe();
  const status = me.error instanceof ApiError ? me.error.status : null;

  useEffect(() => {
    if (status === 401) router.replace("/platform/login");
  }, [status, router]);

  if (me.data) return <PlatformSessionContext.Provider value={me.data}>{children}</PlatformSessionContext.Provider>;
  if (me.isPending || status === 401) return <FullScreenLoader />;
  return (
    <main className="flex min-h-screen items-center justify-center">
      <ErrorState error={me.error} onRetry={() => me.refetch()} />
    </main>
  );
}

export function usePlatformSession(): PlatformUser {
  const session = useContext(PlatformSessionContext);
  if (!session) throw new Error("usePlatformSession doit être utilisé sous <PlatformGate>.");
  return session;
}
