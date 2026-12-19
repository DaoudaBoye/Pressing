import type { Metadata } from "next";
import { PageHeader } from "@/components/layout/page-header";
import { SystemStatusCard } from "@/features/system/system-status-card";

export const metadata: Metadata = { title: "Tableau de bord" };

export default function DashboardPage() {
  return (
    <>
      <PageHeader
        title="Tableau de bord"
        description="Les indicateurs d’activité apparaîtront ici dès que les commandes et la caisse seront livrées."
      />
      <div className="grid gap-6 lg:grid-cols-2">
        <SystemStatusCard />
      </div>
    </>
  );
}
