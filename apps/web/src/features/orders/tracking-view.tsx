"use client";

import { CheckCircle2, Clock, PackageCheck, Shirt, XCircle } from "lucide-react";
import { Brand } from "@/components/layout/brand";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { formatDateTime, formatPhone, formatXOF } from "@/lib/format";
import { cn } from "@/lib/utils";
import { useTracking, type OrderStatus } from "./api";

const STEPS: { status: OrderStatus; label: string; icon: typeof Clock }[] = [
  { status: "received", label: "Déposée", icon: Clock },
  { status: "in_progress", label: "En traitement", icon: Shirt },
  { status: "ready", label: "Prête à retirer", icon: PackageCheck },
  { status: "delivered", label: "Retirée", icon: CheckCircle2 },
];

/** Page publique ouverte depuis le QR code du ticket : état de la commande, sans donnée personnelle. */
export function TrackingView({ token }: { token: string }) {
  const tracking = useTracking(token);

  return (
    <main className="bg-canvas flex min-h-screen flex-col items-center px-4 py-10">
      <Brand />
      <Card className="mt-6 w-full max-w-md">
        <CardContent className="space-y-5 py-6">
          {tracking.isPending ? (
            <div className="space-y-3" aria-busy="true" aria-label="Chargement">
              <Skeleton className="h-6 w-1/2" />
              <Skeleton className="h-24 w-full" />
            </div>
          ) : tracking.error ? (
            <div role="alert" className="text-center">
              <p className="font-medium">Commande introuvable</p>
              <p className="text-ink-muted mt-1 text-sm">
                Ce lien de suivi n&apos;est pas valide. Vérifiez le QR code de votre ticket ou contactez votre pressing.
              </p>
            </div>
          ) : (
            <TrackingDetails data={tracking.data} />
          )}
        </CardContent>
      </Card>
    </main>
  );
}

function TrackingDetails({ data }: { data: NonNullable<ReturnType<typeof useTracking>["data"]> }) {
  const current = STEPS.findIndex((step) => step.status === data.status);

  return (
    <>
      <div className="text-center">
        <p className="text-ink-muted text-sm">{data.company}</p>
        <h1 className="font-mono text-2xl font-bold">{data.number}</h1>
        <p className="mt-1 text-lg font-semibold">{data.status_label}</p>
      </div>

      {data.status === "cancelled" ? (
        <p className="bg-danger-soft text-danger flex items-center gap-2 rounded-lg px-4 py-3 text-sm">
          <XCircle className="size-4" aria-hidden /> Cette commande a été annulée. Contactez votre pressing.
        </p>
      ) : (
        <ol className="space-y-3" aria-label="Étapes de la commande">
          {STEPS.map((step, index) => (
            <li
              key={step.status}
              aria-current={index === current ? "step" : undefined}
              className={cn("flex items-center gap-3 text-sm", index > current && "text-ink-faint")}
            >
              <span
                className={cn(
                  "grid size-8 place-items-center rounded-full",
                  index <= current ? "bg-accent text-white" : "bg-subtle",
                )}
              >
                <step.icon className="size-4" aria-hidden />
              </span>
              <span className={cn(index === current && "font-semibold")}>{step.label}</span>
            </li>
          ))}
        </ol>
      )}

      <dl className="border-border grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 border-t pt-4 text-sm">
        <dt className="text-ink-muted">Retrait prévu</dt>
        <dd className="text-right font-medium">{formatDateTime(data.promised_at)}</dd>
        <dt className="text-ink-muted">Pièces</dt>
        <dd className="text-right">
          {data.pieces_ready > 0 ? `${data.pieces_ready} prête(s) sur ${data.pieces}` : data.pieces}
        </dd>
        <dt className="text-ink-muted">Montant</dt>
        <dd className="text-right">{formatXOF(data.total)}</dd>
        <dt className="text-ink-muted">Agence</dt>
        <dd className="text-right">
          {data.agency.name}
          {data.agency.phone && <span className="block text-xs">{formatPhone(data.agency.phone)}</span>}
          {data.agency.address && <span className="text-ink-muted block text-xs">{data.agency.address}</span>}
        </dd>
      </dl>
    </>
  );
}
