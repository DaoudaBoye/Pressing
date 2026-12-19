import type { ReactNode } from "react";
import { PageHeader } from "@/components/layout/page-header";
import { SettingsNav } from "@/features/settings/settings-nav";

export default function SettingsLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <>
      <PageHeader title="Paramètres" description="Entreprise, agences, employés et droits d'accès." />
      <SettingsNav />
      {children}
    </>
  );
}
