import type { ReactNode } from "react";
import { Skeleton } from "@/components/ui/skeleton";

export function FullScreenLoader() {
  return (
    <div className="flex min-h-screen" aria-busy="true" aria-label="Chargement de la session">
      <div className="border-border bg-surface hidden w-60 border-r p-4 lg:block">
        <Skeleton className="h-7 w-28" />
        <div className="mt-8 space-y-2">
          {Array.from({ length: 6 }, (_, i) => (
            <Skeleton key={i} className="h-7 w-full" />
          ))}
        </div>
      </div>
      <div className="flex-1 p-8">
        <Skeleton className="h-7 w-64" />
        <Skeleton className="mt-6 h-40 w-full max-w-3xl" />
      </div>
    </div>
  );
}

export function FullScreenMessage({ icon, title, children }: { icon: ReactNode; title: string; children: ReactNode }) {
  return (
    <main className="flex min-h-screen items-center justify-center px-4">
      <div role="alert" className="max-w-md text-center">
        <div className="mb-4 flex justify-center">{icon}</div>
        <h1 className="text-ink text-lg font-semibold">{title}</h1>
        <div className="text-ink-muted mt-2 text-sm">{children}</div>
      </div>
    </main>
  );
}
