"use client";

import { createContext, useContext, useMemo, type ReactNode } from "react";
import type { Permission } from "@/lib/api/types";
import type { Me } from "./api";

type Session = Me & {
  /** Confort d'affichage uniquement : l'API vérifie chaque permission. */
  can: (...permissions: Permission[]) => boolean;
  /** L'entreprise n'accepte plus de modifications (abonnement en lecture seule). */
  readOnly: boolean;
};

const SessionContext = createContext<Session | null>(null);

export function SessionProvider({ me, children }: { me: Me; children: ReactNode }) {
  const value = useMemo<Session>(() => {
    const granted = new Set(me.permissions);
    return {
      ...me,
      can: (...permissions) => permissions.some((permission) => granted.has(permission)),
      readOnly: me.company.status === "read_only",
    };
  }, [me]);

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}

export function useSession(): Session {
  const session = useContext(SessionContext);
  if (!session) throw new Error("useSession doit être utilisé sous <AuthGate>.");
  return session;
}
