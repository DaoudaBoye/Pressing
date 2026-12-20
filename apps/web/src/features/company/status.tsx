import { Badge } from "@/components/ui/badge";
import type { Schema } from "@/lib/api/types";

export type CompanyStatus = Schema<"CompanyResource">["status"];

const tones = {
  trialing: "accent",
  active: "success",
  past_due: "warning",
  read_only: "warning",
  suspended: "danger",
  closed: "neutral",
} as const satisfies Record<CompanyStatus, string>;

export function CompanyStatusBadge({ status, label }: { status: CompanyStatus; label: string }) {
  return <Badge tone={tones[status]}>{label}</Badge>;
}

/** Jours restants (arrondis au supérieur) avant une échéance ; négatif si dépassée. */
export function daysUntil(iso: string, now: Date = new Date()): number {
  return Math.ceil((new Date(iso).getTime() - now.getTime()) / 86_400_000);
}
