"use client";

import { useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { DialogBody, DialogContent, DialogFooter } from "@/components/ui/dialog";
import { Field } from "@/components/ui/field";
import { Input, Textarea } from "@/components/ui/input";
import { CompanyStatusBadge } from "@/features/company/status";
import { notifyError } from "@/lib/forms";
import { DISPLAY_TIME_ZONE, formatDate, formatDateTime } from "@/lib/format";
import { useReactivateTenant, useSuspendTenant, useUpdateTenant, type Tenant } from "./api";
import { usePlatformSession } from "./platform-gate";

/** Date ISO → « AAAA-MM-JJ » dans le fuseau d'affichage, pour un <input type="date">. */
const toDateInput = (iso: string | null) =>
  iso ? new Intl.DateTimeFormat("en-CA", { timeZone: DISPLAY_TIME_ZONE }).format(new Date(iso)) : "";

function Row({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4 py-2 text-sm">
      <dt className="text-ink-muted">{label}</dt>
      <dd className="text-right">{children}</dd>
    </div>
  );
}

export function TenantSheetContent({ tenant, onClose }: { tenant: Tenant; onClose: () => void }) {
  const admin = usePlatformSession();
  const suspend = useSuspendTenant();
  const reactivate = useReactivateTenant();
  const update = useUpdateTenant();
  const [reason, setReason] = useState("");
  const [trialEnd, setTrialEnd] = useState(toDateInput(tenant.trial_ends_at));
  const suspended = tenant.status === "suspended";

  const run = async (action: () => Promise<unknown>, success: string) => {
    try {
      await action();
      toast.success(success);
      onClose();
    } catch (error) {
      notifyError(error);
    }
  };

  return (
    <DialogContent variant="sheet" title={tenant.name} description={`Ouverte le ${formatDate(tenant.created_at)}`}>
      <DialogBody className="space-y-6">
        <dl className="divide-border divide-y">
          <Row label="Statut">
            <CompanyStatusBadge status={tenant.status} label={tenant.status_label} />
          </Row>
          {tenant.trial_ends_at && <Row label="Fin de l'essai">{formatDate(tenant.trial_ends_at)}</Row>}
          <Row label="Agences">{tenant.agencies_count}</Row>
          <Row label="Employés">{tenant.users_count}</Row>
          <Row label="Téléphone">{tenant.phone ?? "—"}</Row>
          <Row label="E-mail">{tenant.email ?? "—"}</Row>
          {suspended && (
            <>
              <Row label="Suspendue le">{tenant.suspended_at ? formatDateTime(tenant.suspended_at) : "—"}</Row>
              <Row label="Motif">{tenant.suspension_reason ?? "—"}</Row>
            </>
          )}
        </dl>

        {admin.can_manage_tenants ? (
          <>
            {tenant.status === "trialing" && (
              <section className="space-y-3">
                <h3 className="text-ink text-sm font-medium">Essai gratuit</h3>
                <div className="flex items-end gap-2">
                  <Field label="Fin de l'essai" htmlFor="trial-end" className="flex-1">
                    <Input
                      id="trial-end"
                      type="date"
                      value={trialEnd}
                      onChange={(event) => setTrialEnd(event.target.value)}
                    />
                  </Field>
                  <Button
                    variant="secondary"
                    disabled={!trialEnd || trialEnd === toDateInput(tenant.trial_ends_at) || update.isPending}
                    onClick={() =>
                      run(
                        // Fin de journée à Dakar (UTC+0 toute l'année).
                        () => update.mutateAsync({ id: tenant.id, input: { trial_ends_at: `${trialEnd}T23:59:59Z` } }),
                        "Date de fin d'essai mise à jour.",
                      )
                    }
                  >
                    Enregistrer
                  </Button>
                </div>
              </section>
            )}

            {suspended ? (
              <section className="space-y-2">
                <h3 className="text-ink text-sm font-medium">Réactiver</h3>
                <p className="text-ink-muted text-sm">Les employés pourront de nouveau se connecter.</p>
              </section>
            ) : (
              <section className="space-y-3">
                <h3 className="text-ink text-sm font-medium">Suspendre l&apos;entreprise</h3>
                <p className="text-ink-muted text-sm">
                  Plus aucun employé ne pourra se connecter. Les données sont conservées et l&apos;opération est
                  réversible.
                </p>
                <Field label="Motif" htmlFor="suspend-reason">
                  <Textarea
                    id="suspend-reason"
                    rows={2}
                    value={reason}
                    onChange={(event) => setReason(event.target.value)}
                  />
                </Field>
              </section>
            )}
          </>
        ) : (
          <p className="text-ink-muted text-sm">Votre rôle permet la consultation uniquement.</p>
        )}
      </DialogBody>
      <DialogFooter>
        <Button variant="secondary" onClick={onClose}>
          Fermer
        </Button>
        {admin.can_manage_tenants &&
          (suspended ? (
            <Button
              disabled={reactivate.isPending}
              onClick={() => run(() => reactivate.mutateAsync(tenant.id), `${tenant.name} est réactivée.`)}
            >
              Réactiver
            </Button>
          ) : (
            <Button
              variant="danger"
              disabled={!reason.trim() || suspend.isPending}
              onClick={() =>
                run(
                  () => suspend.mutateAsync({ id: tenant.id, reason: reason.trim() }),
                  `${tenant.name} est suspendue.`,
                )
              }
            >
              Suspendre
            </Button>
          ))}
      </DialogFooter>
    </DialogContent>
  );
}
