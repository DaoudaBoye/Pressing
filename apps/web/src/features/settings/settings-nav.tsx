"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useSession } from "@/features/auth/session";
import type { Permission } from "@/lib/api/types";
import { cn } from "@/lib/utils";

export const settingsTabs: { label: string; href: string; anyOf: Permission[] }[] = [
  { label: "Entreprise", href: "/settings/company", anyOf: ["company.manage"] },
  { label: "Agences", href: "/settings/agencies", anyOf: ["agencies.manage"] },
  { label: "Employés", href: "/settings/users", anyOf: ["users.view", "users.manage"] },
  { label: "Rôles", href: "/settings/roles", anyOf: ["roles.manage"] },
  { label: "Journal d'audit", href: "/settings/audit", anyOf: ["audit.view"] },
];

export function SettingsNav() {
  const pathname = usePathname();
  const { can } = useSession();
  const tabs = settingsTabs.filter((tab) => can(...tab.anyOf));

  return (
    <nav aria-label="Paramètres" className="border-border mb-6 flex gap-1 overflow-x-auto border-b">
      {tabs.map((tab) => {
        const active = pathname.startsWith(tab.href);
        return (
          <Link
            key={tab.href}
            href={tab.href}
            aria-current={active ? "page" : undefined}
            className={cn(
              "-mb-px border-b-2 px-3 py-2 text-sm whitespace-nowrap transition-colors",
              active ? "border-accent text-ink font-medium" : "text-ink-muted hover:text-ink border-transparent",
            )}
          >
            {tab.label}
          </Link>
        );
      })}
    </nav>
  );
}

/** Message affiché quand la page demandée exige une permission absente (l'API refuserait de toute façon). */
export function RequirePermission({ anyOf, children }: { anyOf: Permission[]; children: React.ReactNode }) {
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
