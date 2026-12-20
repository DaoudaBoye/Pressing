"use client";

import { TabNav } from "@/components/layout/tab-nav";
import { useSession } from "@/features/auth/session";
import type { Permission } from "@/lib/api/types";

export const settingsTabs: { label: string; href: string; anyOf: Permission[] }[] = [
  { label: "Entreprise", href: "/settings/company", anyOf: ["company.manage"] },
  { label: "Agences", href: "/settings/agencies", anyOf: ["agencies.manage"] },
  { label: "Employés", href: "/settings/users", anyOf: ["users.view", "users.manage"] },
  { label: "Rôles", href: "/settings/roles", anyOf: ["roles.manage"] },
  { label: "Journal d'audit", href: "/settings/audit", anyOf: ["audit.view"] },
];

export function SettingsNav() {
  const { can } = useSession();
  return <TabNav label="Paramètres" tabs={settingsTabs.filter((tab) => can(...tab.anyOf))} />;
}
