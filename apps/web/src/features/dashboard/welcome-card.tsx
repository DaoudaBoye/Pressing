"use client";

import { Building2 } from "lucide-react";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { useSession } from "@/features/auth/session";

/** Résumé réel de la session : employé, rôles et agences accessibles. */
export function WelcomeCard() {
  const { user, roles, agencies, company } = useSession();

  return (
    <Card>
      <CardHeader>
        <div>
          <CardTitle>Bonjour, {user.name}</CardTitle>
          <CardDescription>
            {roles.map((role) => role.label).join(", ") || "Aucun rôle"} · {company.name}
          </CardDescription>
        </div>
      </CardHeader>
      <CardContent>
        <p className="text-ink-muted mb-2 text-xs font-medium tracking-wide uppercase">
          {agencies.length > 1 ? "Vos agences" : "Votre agence"}
        </p>
        {agencies.length === 0 ? (
          <p className="text-ink-muted text-sm">Aucune agence ne vous est attribuée. Contactez votre responsable.</p>
        ) : (
          <ul className="space-y-1.5">
            {agencies.map((agency) => (
              <li key={agency.id} className="flex items-center gap-2 text-sm">
                <Building2 className="text-ink-faint size-4" aria-hidden />
                <span>{agency.name}</span>
                <span className="text-ink-faint font-mono text-xs">{agency.code}</span>
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}
