import { AlertTriangle, type LucideIcon } from "lucide-react";
import type { ReactNode } from "react";
import { Skeleton } from "./skeleton";
import { Button } from "./button";

export function EmptyState({
  icon: Icon,
  title,
  description,
  action,
}: {
  icon: LucideIcon;
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col items-center px-6 py-12 text-center">
      <span className="bg-subtle text-ink-muted mb-3 grid size-10 place-items-center rounded-full">
        <Icon className="size-5" aria-hidden />
      </span>
      <p className="text-ink font-medium">{title}</p>
      {description && <p className="text-ink-muted mt-1 max-w-sm text-sm">{description}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}

export function ErrorState({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const message = error instanceof Error ? error.message : "Une erreur inattendue est survenue.";
  return (
    <div role="alert" className="flex flex-col items-center px-6 py-12 text-center">
      <span className="bg-danger-soft text-danger mb-3 grid size-10 place-items-center rounded-full">
        <AlertTriangle className="size-5" aria-hidden />
      </span>
      <p className="text-ink font-medium">Chargement impossible</p>
      <p className="text-ink-muted mt-1 max-w-sm text-sm">{message}</p>
      {onRetry && (
        <Button variant="secondary" size="sm" className="mt-4" onClick={onRetry}>
          Réessayer
        </Button>
      )}
    </div>
  );
}

export function TableSkeleton({ rows = 5 }: { rows?: number }) {
  return (
    <div className="space-y-3 p-4" aria-busy="true" aria-label="Chargement">
      {Array.from({ length: rows }, (_, i) => (
        <Skeleton key={i} className="h-8 w-full" />
      ))}
    </div>
  );
}
