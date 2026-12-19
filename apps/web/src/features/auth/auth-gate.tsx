"use client";

import { Lock } from "lucide-react";
import { useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { FullScreenLoader, FullScreenMessage } from "@/components/layout/full-screen-state";
import { Button } from "@/components/ui/button";
import { ErrorState } from "@/components/ui/states";
import { ApiError } from "@/lib/api/client";
import { useLogout, useMe } from "./api";
import { SessionProvider } from "./session";

/**
 * Charge la session de l'employé. Sans session → page de connexion.
 * Compte désactivé ou entreprise suspendue (403) → écran explicatif.
 */
export function AuthGate({ children }: { children: ReactNode }) {
  const router = useRouter();
  const me = useMe();
  const logout = useLogout();
  const status = me.error instanceof ApiError ? me.error.status : null;

  useEffect(() => {
    if (status === 401) router.replace("/login");
  }, [status, router]);

  if (me.data) return <SessionProvider me={me.data}>{children}</SessionProvider>;
  if (me.isPending || status === 401) return <FullScreenLoader />;

  if (status === 403) {
    return (
      <FullScreenMessage
        icon={
          <span className="bg-warning-soft text-warning grid size-12 place-items-center rounded-full">
            <Lock className="size-5" aria-hidden />
          </span>
        }
        title="Accès indisponible"
      >
        <p>{me.error?.message}</p>
        <Button
          variant="secondary"
          className="mt-6"
          onClick={() => logout.mutate(undefined, { onSettled: () => router.replace("/login") })}
        >
          Se déconnecter
        </Button>
      </FullScreenMessage>
    );
  }

  return (
    <main className="flex min-h-screen items-center justify-center">
      <ErrorState error={me.error} onRetry={() => me.refetch()} />
    </main>
  );
}
