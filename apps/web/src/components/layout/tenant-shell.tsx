"use client";

import { AlertTriangle, Menu } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState, type ReactNode } from "react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent } from "@/components/ui/dialog";
import { useLogout } from "@/features/auth/api";
import { useSession } from "@/features/auth/session";
import { CompanyStatusBadge, daysUntil } from "@/features/company/status";
import { formatDate } from "@/lib/format";
import { AppSidebar, SidebarNav } from "./app-sidebar";
import { visibleNavigation } from "./navigation";
import { UserMenu } from "./user-menu";

function StatusBanner() {
  const { company } = useSession();
  if (company.status === "read_only") {
    return (
      <div role="status" className="bg-warning-soft text-warning border-b border-amber-200 px-6 py-2 text-sm">
        <AlertTriangle className="mr-2 inline size-4" aria-hidden />
        Votre abonnement est en lecture seule : la consultation reste possible, les modifications sont bloquées.
      </div>
    );
  }
  if (company.status === "past_due") {
    return (
      <div role="status" className="bg-warning-soft text-warning border-b border-amber-200 px-6 py-2 text-sm">
        <AlertTriangle className="mr-2 inline size-4" aria-hidden />
        Un paiement de votre abonnement est en retard. Régularisez-le pour éviter le passage en lecture seule.
      </div>
    );
  }
  return null;
}

function TrialHint() {
  const { company } = useSession();
  if (company.status !== "trialing" || !company.trial_ends_at) return null;
  const days = daysUntil(company.trial_ends_at);
  return (
    <span
      className="text-ink-muted hidden text-xs md:inline"
      title={`Fin de l'essai : ${formatDate(company.trial_ends_at)}`}
    >
      {days > 0 ? `${days} jour${days > 1 ? "s" : ""} d'essai restant${days > 1 ? "s" : ""}` : "Essai terminé"}
    </span>
  );
}

export function TenantShell({ children }: { children: ReactNode }) {
  const session = useSession();
  const router = useRouter();
  const logout = useLogout();
  const [mobileOpen, setMobileOpen] = useState(false);
  const sections = visibleNavigation(session.can);
  const roleLabel = session.roles.map((role) => role.label).join(", ");

  return (
    <div className="flex min-h-screen">
      <AppSidebar sections={sections} />
      <div className="flex min-w-0 flex-1 flex-col">
        <header className="border-border bg-surface/90 sticky top-0 z-30 flex h-14 items-center gap-3 border-b px-4 backdrop-blur lg:px-6">
          <Button
            variant="ghost"
            size="icon"
            className="lg:hidden"
            aria-label="Ouvrir le menu"
            onClick={() => setMobileOpen(true)}
          >
            <Menu />
          </Button>
          <div className="flex min-w-0 flex-1 items-center gap-2">
            <span className="truncate text-sm font-semibold" data-testid="company-name">
              {session.company.name}
            </span>
            <CompanyStatusBadge status={session.company.status} label={session.company.status_label} />
            <TrialHint />
          </div>
          <UserMenu
            name={session.user.name}
            subtitle={roleLabel || (session.user.email ?? session.user.phone ?? "")}
            onAccount={() => router.push("/account")}
            onLogout={() => logout.mutate(undefined, { onSettled: () => router.replace("/login") })}
          />
        </header>
        <StatusBanner />
        <main className="min-w-0 flex-1">
          <div className="mx-auto max-w-6xl px-4 py-8 lg:px-6">{children}</div>
        </main>
      </div>

      <Dialog open={mobileOpen} onOpenChange={setMobileOpen}>
        <DialogContent title="Menu" variant="sheet" className="right-auto left-0 max-w-72">
          <SidebarNav sections={sections} onNavigate={() => setMobileOpen(false)} />
        </DialogContent>
      </Dialog>
    </div>
  );
}
