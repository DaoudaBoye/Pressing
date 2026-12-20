"use client";

import type { ReactNode } from "react";
import type { Permission } from "@/lib/api/types";
import { useSession } from "./session";

/** Message affiché quand la page demandée exige une permission absente (l'API refuserait de toute façon). */
export function RequirePermission({ anyOf, children }: { anyOf: Permission[]; children: ReactNode }) {
  const { can } = useSession();
  if (!can(...anyOf)) {
    return (
      <p role="alert" className="text-ink-muted py-12 text-center text-sm">
        Vous n&apos;avez pas les droits nécessaires pour consulter cette page.
      </p>
    );
  }
  return <>{children}</>;
}
