import type { ReactNode } from "react";
import { Brand } from "./brand";

/** Écran centré des pages de connexion. */
export function AuthScreen({
  title,
  description,
  children,
  suffix,
}: {
  title: string;
  description: string;
  children: ReactNode;
  suffix?: string;
}) {
  return (
    <main className="flex min-h-screen flex-col items-center justify-center px-4 py-12">
      <div className="w-full max-w-sm">
        <div className="mb-8 flex justify-center">
          <Brand suffix={suffix} />
        </div>
        <div className="rounded-card border-border bg-surface border p-6 shadow-xs">
          <h1 className="text-ink text-lg font-semibold tracking-tight">{title}</h1>
          <p className="text-ink-muted mt-1 mb-6 text-sm">{description}</p>
          {children}
        </div>
      </div>
    </main>
  );
}
